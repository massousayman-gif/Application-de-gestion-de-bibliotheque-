<?php

namespace App\Controller;

use App\Entity\Book;
use App\Repository\BookRepository;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/books')]
#[IsGranted('ROLE_USER')]
class BookController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly BookRepository $bookRepository,
        private readonly CategorieRepository $categorieRepository,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', name: 'api_books_index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = min(50, max(1, (int) $request->query->get('limit', 10)));
        $categorie = $request->query->get('categorie');

        $qb = $this->bookRepository->createQueryBuilder('b')
            ->leftJoin('b.categorie', 'c')
            ->addSelect('c');

        if ($categorie !== null && $categorie !== '') {
            if (ctype_digit((string) $categorie)) {
                $qb->andWhere('c.id = :catId')->setParameter('catId', (int) $categorie);
            } else {
                $qb->andWhere('LOWER(c.nom) = :catNom')->setParameter('catNom', mb_strtolower((string) $categorie));
            }
        }

        $countQb = clone $qb;
        $total = (int) $countQb->select('COUNT(b.id)')->resetDQLPart('orderBy')->getQuery()->getSingleScalarResult();

        $books = $qb->orderBy('b.id', 'DESC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $this->json([
            'data' => array_map(fn (Book $b) => $this->serializeBook($b), $books),
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'totalPages' => (int) ceil($total / $limit),
            ],
        ]);
    }

    #[Route('', name: 'api_books_create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['error' => 'JSON invalide.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $book = new Book();
        $this->hydrateBook($book, $data);

        $errors = $this->validate($book);
        if ($errors !== []) {
            return $this->json(['error' => 'Validation échouée.', 'violations' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->persist($book);
        $this->em->flush();

        return $this->json($this->serializeBook($book), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_books_update', methods: ['PUT', 'PATCH'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(int $id, Request $request): JsonResponse
    {
        $book = $this->bookRepository->find($id);
        if ($book === null) {
            return $this->json(['error' => 'Livre introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['error' => 'JSON invalide.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->hydrateBook($book, $data);

        $errors = $this->validate($book);
        if ($errors !== []) {
            return $this->json(['error' => 'Validation échouée.', 'violations' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->flush();

        return $this->json($this->serializeBook($book));
    }

    #[Route('/{id}', name: 'api_books_delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(int $id): JsonResponse
    {
        $book = $this->bookRepository->find($id);
        if ($book === null) {
            return $this->json(['error' => 'Livre introuvable.'], Response::HTTP_NOT_FOUND);
        }

        // Refusé s'il a un emprunt, en cours ou dans l'historique
        if (!$book->getEmprunts()->isEmpty()) {
            return $this->json(['error' => 'Suppression impossible : ce livre a des emprunts.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->em->remove($book);
        $this->em->flush();

        return $this->json(['message' => 'Livre supprimé.']);
    }

    private function hydrateBook(Book $book, array $data): void
    {
        if (array_key_exists('titre', $data)) {
            $book->setTitre((string) $data['titre']);
        }
        if (array_key_exists('auteur', $data)) {
            $book->setAuteur((string) $data['auteur']);
        }
        if (array_key_exists('isbn', $data)) {
            $book->setIsbn((string) $data['isbn']);
        }
        // À l'ajout, le formulaire React actuel n'envoie que quantiteDisponible
        $total = $data['quantiteTotale']
            ?? ($book->getId() === null ? ($data['quantiteDisponible'] ?? null) : null);
        if ($total !== null) {
            // Disponible = total - exemplaires actuellement empruntés
            $empruntes = $book->getEmprunts()
                ->filter(static fn ($e): bool => $e->getDateRetourEffective() === null)
                ->count();
            $book->setQuantiteTotale((int) $total);
            $book->setQuantiteDisponible((int) $total - $empruntes);
        }
        if (array_key_exists('categorieId', $data)) {
            $categorie = $data['categorieId'] !== null
                ? $this->categorieRepository->find((int) $data['categorieId'])
                : null;
            $book->setCategorie($categorie);
        }
    }

    private function validate(Book $book): array
    {
        $errors = [];
        foreach ($this->validator->validate($book) as $violation) {
            $errors[$violation->getPropertyPath()] = $violation->getMessage();
        }
        return $errors;
    }

    private function serializeBook(Book $book): array
    {
        return [
            'id' => $book->getId(),
            'titre' => $book->getTitre(),
            'auteur' => $book->getAuteur(),
            'isbn' => $book->getIsbn(),
            'quantiteTotale' => $book->getQuantiteTotale(),
            'quantiteDisponible' => $book->getQuantiteDisponible(),
            'disponible' => $book->isDisponible(),
            'categorie' => $book->getCategorie()?->getNom(),
            'categorieId' => $book->getCategorie()?->getId(),
        ];
    }
}
