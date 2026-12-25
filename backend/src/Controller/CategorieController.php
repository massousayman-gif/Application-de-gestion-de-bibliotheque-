<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// Préfixe commun à toutes les routes de ce contrôleur
#[Route('/api/categories', name: 'api_categories_')]
class CategorieController extends AbstractController
{
    public function __construct(
        private CategorieRepository $categorieRepository, // Requêtes de lecture (find, findBy)
        private EntityManagerInterface $entityManager    // Écriture / suppression en base
    ) {
    }

    // Lecture publique (catalogue) : GET /api/categories
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $categories = $this->categorieRepository->findBy([], ['id' => 'ASC']);
        $data = array_map(fn(Categorie $c) => $this->serializeCategorie($c), $categories);

        return $this->json($data, Response::HTTP_OK);
    }

    // Détail d'une catégorie : GET /api/categories/{id}
    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $categorie = $this->categorieRepository->find($id);
        if (!$categorie instanceof Categorie) {
            return $this->json(['error' => 'Catégorie introuvable.'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($this->serializeCategorie($categorie), Response::HTTP_OK);
    }

    // Création réservée aux admins (JWT + ROLE_ADMIN) : POST /api/categories
    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return $this->json(['error' => 'JSON invalide.'], Response::HTTP_BAD_REQUEST);
        }

        $nom = trim((string) ($payload['nom'] ?? ''));
        if ($nom === '') {
            return $this->json(['error' => 'Le champ nom est requis.'], Response::HTTP_BAD_REQUEST);
        }

        // Nom unique (contrainte en base) : renvoyer 422 proprement au lieu d'une erreur SQL 500
        if ($this->categorieRepository->findOneBy(['nom' => $nom]) !== null) {
            return $this->json(
                ['error' => sprintf('La catégorie "%s" existe déjà.', $nom)],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $categorie = new Categorie();
        $categorie->setNom($nom);

        $this->entityManager->persist($categorie);
        $this->entityManager->flush();

        // 201 Created avec la ressource nouvellement créée
        return $this->json($this->serializeCategorie($categorie), Response::HTTP_CREATED);
    }

    // Mise à jour partielle ou complète : PUT/PATCH /api/categories/{id}
    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(int $id, Request $request): JsonResponse
    {
        $categorie = $this->categorieRepository->find($id);
        if (!$categorie instanceof Categorie) {
            return $this->json(['error' => 'Catégorie introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return $this->json(['error' => 'JSON invalide.'], Response::HTTP_BAD_REQUEST);
        }

        // array_key_exists permet de distinguer une clé absente d'une mise à jour explicite
        if (array_key_exists('nom', $payload)) {
            $nom = trim((string) $payload['nom']);
            if ($nom === '') {
                return $this->json(['error' => 'Le champ nom ne peut pas être vide.'], Response::HTTP_BAD_REQUEST);
            }

            // Un autre id ne doit pas porter déjà ce nom
            $existant = $this->categorieRepository->findOneBy(['nom' => $nom]);
            if ($existant !== null && $existant->getId() !== $categorie->getId()) {
                return $this->json(
                    ['error' => sprintf('La catégorie "%s" existe déjà.', $nom)],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }

            $categorie->setNom($nom);
        }

        $this->entityManager->flush();

        return $this->json($this->serializeCategorie($categorie), Response::HTTP_OK);
    }

    // Suppression sécurisée : DELETE /api/categories/{id}
    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(int $id): JsonResponse
    {
        $categorie = $this->categorieRepository->find($id);
        if (!$categorie instanceof Categorie) {
            return $this->json(['error' => 'Catégorie introuvable.'], Response::HTTP_NOT_FOUND);
        }

        // Garde-fou métier : évite de casser les livres rattachés
        if ($categorie->getBooks()->count() > 0) {
            return $this->json(
                ['error' => 'Impossible de supprimer une catégorie qui contient encore des livres.'],
                Response::HTTP_CONFLICT
            );
        }

        $this->entityManager->remove($categorie);
        $this->entityManager->flush();

        // 204 No Content : suppression réussie sans corps de réponse
        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    // Formatage explicite du JSON renvoyé au frontend React
    private function serializeCategorie(Categorie $categorie): array
    {
        return [
            'id' => $categorie->getId(),
            'nom' => $categorie->getNom(),
        ];
    }
}

