<?php

namespace App\Controller;

use App\Entity\Book;
use App\Entity\Emprunt;
use App\Entity\User;
use App\Repository\BookRepository;
use App\Repository\EmpruntRepository;
use App\Service\EmpruntService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/emprunts', name: 'api_emprunts_')]
#[IsGranted('ROLE_USER')]
class EmpruntController extends AbstractController
{
    public function __construct(
        private EmpruntService $empruntService,
        private EmpruntRepository $empruntRepository,
        private BookRepository $bookRepository
    ) {
    }

    /**
     * Lister tous les emprunts (Admin uniquement).
     */
    #[Route('', name: 'list', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function list(): JsonResponse
    {
        $emprunts = $this->empruntRepository->findAll();
        $data = array_map(fn(Emprunt $e) => $this->serializeEmprunt($e), $emprunts);

        return $this->json($data, Response::HTTP_OK);
    }

    /**
     * Lister les emprunts de l'utilisateur connecté.
     */
    #[Route('/me', name: 'me', methods: ['GET'])]
    public function myEmprunts(): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(['error' => 'Utilisateur non authentifié.'], Response::HTTP_UNAUTHORIZED);
        }

        $emprunts = $this->empruntRepository->findBy(['user' => $user], ['id' => 'DESC']);
        $data = array_map(fn(Emprunt $e) => $this->serializeEmprunt($e), $emprunts);

        return $this->json($data, Response::HTTP_OK);
    }

    /**
     * Emprunter un livre.
     * Body JSON attendu : { "bookId": 1, "dureeJours": 14 } (dureeJours optionnel)
     */
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(['error' => 'Utilisateur non authentifié.'], Response::HTTP_UNAUTHORIZED);
        }

        $payload = json_decode($request->getContent(), true);
        if (!isset($payload['bookId'])) {
            return $this->json(['error' => 'Le champ bookId est requis.'], Response::HTTP_BAD_REQUEST);
        }

        $book = $this->bookRepository->find((int) $payload['bookId']);
        if (!$book instanceof Book) {
            return $this->json(['error' => 'Livre introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $dureeJours = isset($payload['dureeJours']) ? (int) $payload['dureeJours'] : 14;

        try {
            $emprunt = $this->empruntService->emprunterLivre($user, $book, $dureeJours);
            return $this->json($this->serializeEmprunt($emprunt), Response::HTTP_CREATED);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_CONFLICT);
        }
    }

    /**
     * Retourner un livre emprunté.
     */
    #[Route('/{id}/retour', name: 'retour', methods: ['POST'])]
    public function retour(int $id): JsonResponse
    {
        $emprunt = $this->empruntRepository->find($id);
        if (!$emprunt instanceof Emprunt) {
            return $this->json(['error' => 'Emprunt introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $user = $this->getUser();
        if (
            !$this->isGranted('ROLE_ADMIN')
            && $emprunt->getUser()?->getId() !== ($user instanceof User ? $user->getId() : null)
        ) {
            return $this->json(['error' => 'Accès refusé.'], Response::HTTP_FORBIDDEN);
        }

        try {
            $emprunt = $this->empruntService->retournerLivre($emprunt);
            return $this->json($this->serializeEmprunt($emprunt), Response::HTTP_OK);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_CONFLICT);
        }
    }

    private function serializeEmprunt(Emprunt $emprunt): array
    {
        return [
            'id' => $emprunt->getId(),
            'userId' => $emprunt->getUser()?->getId(),
            'userEmail' => $emprunt->getUser()?->getUserIdentifier(),
            'bookId' => $emprunt->getBook()?->getId(),
            'bookTitre' => $emprunt->getBook()?->getTitre(),
            'dateEmprunt' => $emprunt->getDateEmprunt()?->format(\DateTimeInterface::ATOM),
            'dateRetourPrevue' => $emprunt->getDateRetourPrevue()?->format(\DateTimeInterface::ATOM),
            'dateRetourEffective' => $emprunt->getDateRetourEffective()?->format(\DateTimeInterface::ATOM),
            'statut' => $emprunt->getStatut(),
        ];
    }
}
