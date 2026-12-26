<?php

namespace App\Controller;

use App\Entity\Book;
use App\Entity\Emprunt;
use App\Entity\User;
use App\Repository\BookRepository;
use App\Repository\EmpruntRepository;
use App\Repository\UserRepository;
use App\Service\EmpruntService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Emprunts.
 *
 * Selon le plan / CdC, « Enregistrer un emprunt et un retour » est réservé à
 * l'Administrateur (bibliothécaire) :
 *   - GET    /api/admin/emprunts              (filtre statut)
 *   - POST   /api/admin/emprunts              (enregistrer pour un adhérent)
 *   - PATCH  /api/admin/emprunts/{id}/retour  (enregistrer le retour)
 * L'adhérent ne fait que consulter SES propres emprunts :
 *   - GET    /api/emprunts/me
 */
#[IsGranted('ROLE_USER')]
class EmpruntController extends AbstractController
{
    public function __construct(
        private EmpruntService $empruntService,
        private EmpruntRepository $empruntRepository,
        private BookRepository $bookRepository,
        private UserRepository $userRepository
    ) {
    }

    /**
     * Lister les emprunts de l'utilisateur connecté (adhérent : les siens seulement).
     */
    #[Route('/api/emprunts/me', name: 'api_emprunts_me', methods: ['GET'])]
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
     * Lister TOUS les emprunts (Admin uniquement).
     * Filtre optionnel : GET /api/admin/emprunts?statut=en_cours|en_retard|retourne
     */
    #[Route('/api/admin/emprunts', name: 'api_admin_emprunts_list', methods: ['GET'])]
    #[IsGranted('ROLE_ADMIN')]
    public function list(Request $request): JsonResponse
    {
        $statut = (string) $request->query->get('statut', '');
        $emprunts = $this->empruntRepository->findAll();

        if (in_array($statut, ['en_cours', 'en_retard', 'retourne'], true)) {
            $emprunts = array_values(array_filter(
                $emprunts,
                static fn(Emprunt $e): bool => $e->getStatut() === $statut
            ));
        }

        // Du plus récent au plus ancien
        usort($emprunts, static fn(Emprunt $a, Emprunt $b) => $b->getId() <=> $a->getId());

        $data = array_map(fn(Emprunt $e) => $this->serializeEmprunt($e), $emprunts);

        return $this->json($data, Response::HTTP_OK);
    }

    /**
     * Enregistrer un emprunt pour un adhérent (Admin uniquement).
     * Body JSON attendu : { "userId": 10, "bookId": 27 }
     */
    #[Route('/api/admin/emprunts', name: 'api_admin_emprunts_create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload) || !isset($payload['bookId'])) {
            return $this->json(['error' => 'Le champ bookId est requis.'], Response::HTTP_BAD_REQUEST);
        }

        $book = $this->bookRepository->find((int) $payload['bookId']);
        if (!$book instanceof Book) {
            return $this->json(['error' => 'Livre introuvable.'], Response::HTTP_NOT_FOUND);
        }

        // Adhérent concerné : userId obligatoire pour savoir qui emprunte
        if (!isset($payload['userId'])) {
            return $this->json(['error' => 'Le champ userId est requis.'], Response::HTTP_BAD_REQUEST);
        }
        $adherent = $this->userRepository->find((int) $payload['userId']);
        if (!$adherent instanceof User) {
            return $this->json(['error' => 'Adhérent introuvable.'], Response::HTTP_NOT_FOUND);
        }

        // Règle du CdC : « Emprunteurs : les adhérents seulement »
        if ($adherent->getRole() === 'ROLE_ADMIN') {
            return $this->json(
                ['error' => 'Seuls les adhérents peuvent emprunter (pas les comptes administrateurs).'],
                Response::HTTP_CONFLICT
            );
        }

        $dureeJours = isset($payload['dureeJours']) ? (int) $payload['dureeJours'] : 14;

        try {
            // Toutes les règles (stock, max 3, même livre) passent par le service
            $emprunt = $this->empruntService->emprunterLivre($adherent, $book, $dureeJours);
            return $this->json($this->serializeEmprunt($emprunt), Response::HTTP_CREATED);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_CONFLICT);
        }
    }

    /**
     * Enregistrer le retour d'un livre (Admin uniquement) — PATCH comme au plan.
     */
    #[Route('/api/admin/emprunts/{id}/retour', name: 'api_admin_emprunts_retour', methods: ['PATCH'])]
    #[IsGranted('ROLE_ADMIN')]
    public function retour(int $id): JsonResponse
    {
        $emprunt = $this->empruntRepository->find($id);
        if (!$emprunt instanceof Emprunt) {
            return $this->json(['error' => 'Emprunt introuvable.'], Response::HTTP_NOT_FOUND);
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
        $user = $emprunt->getUser();

        return [
            'id' => $emprunt->getId(),
            'userId' => $user?->getId(),
            'userEmail' => $user?->getUserIdentifier(),
            'userName' => $user ? trim($user->getPrenom() . ' ' . $user->getNom()) : null,
            'bookId' => $emprunt->getBook()?->getId(),
            'bookTitre' => $emprunt->getBook()?->getTitre(),
            'dateEmprunt' => $emprunt->getDateEmprunt()?->format(\DateTimeInterface::ATOM),
            'dateRetourPrevue' => $emprunt->getDateRetourPrevue()?->format(\DateTimeInterface::ATOM),
            'dateRetourEffective' => $emprunt->getDateRetourEffective()?->format(\DateTimeInterface::ATOM),
            'statut' => $emprunt->getStatut(),
        ];
    }
}
