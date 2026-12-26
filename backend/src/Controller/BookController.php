<?php

namespace App\Controller;

use App\Entity\Book;
use App\Entity\Categorie;
use App\Repository\BookRepository;
use App\Repository\CategorieRepository;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/books', name: 'api_books_')]
class BookController extends AbstractController
{
    public function __construct(
        private BookRepository $bookRepository,
        private CategorieRepository $categorieRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    // Catalogue avec filtres optionnels : GET /api/books?categorieId=1&q=symfony
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $categorieId = $request->query->get('categorieId');
        $search = mb_strtolower(trim((string) $request->query->get('q', '')));

        $criteria = [];
        if ($categorieId !== null && $categorieId !== '') {
            $criteria['categorie'] = (int) $categorieId;
        }

        $books = $this->bookRepository->findBy($criteria, ['id' => 'DESC']);

        // Filtrage texte côté PHP sur titre, auteur, ISBN et nom de catégorie
        // (CdC : « Recherche — Par titre, auteur ou catégorie »), insensible à la casse
        if ($search !== '') {
            $books = array_values(array_filter($books, static function (Book $book) use ($search): bool {
                $titre = mb_strtolower((string) $book->getTitre());
                $auteur = mb_strtolower((string) $book->getAuteur());
                $isbn = mb_strtolower((string) $book->getIsbn());
                $categorie = $book->getCategorie();
                $nomCategorie = $categorie !== null ? mb_strtolower((string) $categorie->getNom()) : '';

                return str_contains($titre, $search)
                    || str_contains($auteur, $search)
                    || str_contains($isbn, $search)
                    || str_contains($nomCategorie, $search);
            }));
        }

        $data = array_map(fn(Book $b) => $this->serializeBook($b), $books);

        return $this->json($data, Response::HTTP_OK);
    }

    // Détail d'un livre : GET /api/books/{id}
    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $book = $this->bookRepository->find($id);
        if (!$book instanceof Book) {
            return $this->json(['error' => 'Livre introuvable.'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($this->serializeBook($book), Response::HTTP_OK);
    }

    // Création d'un livre (Admin uniquement) : POST /api/books
    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return $this->json(['error' => 'JSON invalide.'], Response::HTTP_BAD_REQUEST);
        }

        // Validation minimale des champs obligatoires
        $titre = trim((string) ($payload['titre'] ?? ''));
        $auteur = trim((string) ($payload['auteur'] ?? ''));
        if ($titre === '' || $auteur === '') {
            return $this->json(['error' => 'Les champs titre et auteur sont requis.'], Response::HTTP_BAD_REQUEST);
        }

        // Vérification de l'existence de la catégorie si fournie
        $categorie = null;
        if (isset($payload['categorieId']) && $payload['categorieId'] !== '') {
            $categorie = $this->categorieRepository->find((int) $payload['categorieId']);
            if (!$categorie instanceof Categorie) {
                return $this->json(['error' => 'Catégorie introuvable.'], Response::HTTP_NOT_FOUND);
            }
        }

        $quantite = isset($payload['quantiteDisponible']) ? (int) $payload['quantiteDisponible'] : 1;
        if ($quantite < 0) {
            return $this->json(['error' => 'quantiteDisponible doit être >= 0.'], Response::HTTP_BAD_REQUEST);
        }

        // ISBN unique (contrainte CdC) : renvoyer 422 proprement au lieu d'une erreur SQL 500
        $isbn = isset($payload['isbn']) ? trim((string) $payload['isbn']) : '';
        if ($isbn !== '') {
            $existant = $this->bookRepository->findOneBy(['isbn' => $isbn]);
            if ($existant !== null) {
                return $this->json(
                    ['error' => sprintf('L\'ISBN %s est déjà utilisé par le livre "%s".', $isbn, $existant->getTitre())],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }

        $book = new Book();
        $book->setTitre($titre);
        $book->setAuteur($auteur);
        if ($isbn !== '') {
            $book->setIsbn($isbn);
        }
        $book->setQuantiteTotale($quantite);
        $book->setQuantiteDisponible($quantite);
        if ($categorie !== null) {
            $book->setCategorie($categorie);
        }

        $this->entityManager->persist($book);
        $this->entityManager->flush();

        return $this->json($this->serializeBook($book), Response::HTTP_CREATED);
    }

    // Modification d'un livre : PUT/PATCH /api/books/{id}
    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(int $id, Request $request): JsonResponse
    {
        $book = $this->bookRepository->find($id);
        if (!$book instanceof Book) {
            return $this->json(['error' => 'Livre introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return $this->json(['error' => 'JSON invalide.'], Response::HTTP_BAD_REQUEST);
        }

        if (array_key_exists('titre', $payload)) {
            $titre = trim((string) $payload['titre']);
            if ($titre === '') {
                return $this->json(['error' => 'Le champ titre ne peut pas être vide.'], Response::HTTP_BAD_REQUEST);
            }
            $book->setTitre($titre);
        }

        if (array_key_exists('auteur', $payload)) {
            $auteur = trim((string) $payload['auteur']);
            if ($auteur === '') {
                return $this->json(['error' => 'Le champ auteur ne peut pas être vide.'], Response::HTTP_BAD_REQUEST);
            }
            $book->setAuteur($auteur);
        }

        if (array_key_exists('isbn', $payload)) {
            $book->setIsbn($payload['isbn'] !== null ? (string) $payload['isbn'] : null);
        }

        if (array_key_exists('quantiteDisponible', $payload)) {
            $quantite = (int) $payload['quantiteDisponible'];
            if ($quantite < 0) {
                return $this->json(['error' => 'quantiteDisponible doit être >= 0.'], Response::HTTP_BAD_REQUEST);
            }
            $book->setQuantiteDisponible($quantite);
        }

        // Permet d'affecter, changer ou retirer (null) la catégorie
        if (array_key_exists('categorieId', $payload)) {
            if ($payload['categorieId'] === null || $payload['categorieId'] === '') {
                $book->setCategorie(null);
            } else {
                $categorie = $this->categorieRepository->find((int) $payload['categorieId']);
                if (!$categorie instanceof Categorie) {
                    return $this->json(['error' => 'Catégorie introuvable.'], Response::HTTP_NOT_FOUND);
                }
                $book->setCategorie($categorie);
            }
        }

        $this->entityManager->flush();

        return $this->json($this->serializeBook($book), Response::HTTP_OK);
    }

    // Suppression d'un livre : DELETE /api/books/{id}
    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(int $id): JsonResponse
    {
        $book = $this->bookRepository->find($id);
        if (!$book instanceof Book) {
            return $this->json(['error' => 'Livre introuvable.'], Response::HTTP_NOT_FOUND);
        }

        try {
            $this->entityManager->remove($book);
            $this->entityManager->flush();
        } catch (ForeignKeyConstraintViolationException) {
            // 409 Conflict si l'historique d'emprunts référence encore ce livre
            return $this->json(
                ['error' => 'Impossible de supprimer un livre lié à des emprunts.'],
                Response::HTTP_CONFLICT
            );
        }

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    // Inclut un résumé de la catégorie pour éviter un second appel côté React
    private function serializeBook(Book $book): array
    {
        $categorie = $book->getCategorie();

        return [
            'id' => $book->getId(),
            'titre' => $book->getTitre(),
            'auteur' => $book->getAuteur(),
            'isbn' => $book->getIsbn(),
            'quantiteTotale' => $book->getQuantiteTotale(),
            'quantiteDisponible' => $book->getQuantiteDisponible(),
            'categorie' => $categorie !== null ? [
                'id' => $categorie->getId(),
                'nom' => $categorie->getNom(),
            ] : null,
        ];
    }
}

