<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\EmpruntRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Gestion des adhérents — réservé à l'Administrateur (plan / CdC) :
 *   « Adhérents : créer, consulter, modifier, supprimer,
 *     changer un mot de passe oublié — Administrateur »
 *
 *   GET    /api/admin/adherents              → liste (avec nb d'emprunts)
 *   POST   /api/admin/adherents              → créer un adhérent
 *   GET    /api/admin/adherents/{id}         → consulter une fiche
 *   PUT    /api/admin/adherents/{id}         → modifier
 *   PATCH  /api/admin/adherents/{id}/mot-de-passe → mot de passe oublié
 *   DELETE /api/admin/adherents/{id}         → refusé si historique (409)
 */
#[Route('/api/admin/adherents', name: 'api_admin_adherents_')]
#[IsGranted('ROLE_ADMIN')]
class AdherentController extends AbstractController
{
    public function __construct(
        private UserRepository $userRepository,
        private EmpruntRepository $empruntRepository,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
    }

    /**
     * GET /api/admin/adherents — tous les comptes (sans les mots de passe).
     */
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $users = $this->userRepository->findAll();

        $data = array_map(fn(User $u): array => $this->serialize($u), $users);
        usort($data, static fn(array $a, array $b): int => $a['id'] <=> $b['id']);

        return $this->json($data, Response::HTTP_OK);
    }

    /**
     * POST /api/admin/adherents — créer un adhérent.
     * Body : { "prenom": "...", "nom": "...", "email": "...", "password": "..." }
     */
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return $this->json(['error' => 'JSON invalide.'], Response::HTTP_BAD_REQUEST);
        }

        $prenom = trim((string) ($payload['prenom'] ?? ''));
        $nom = trim((string) ($payload['nom'] ?? ''));
        $email = trim((string) ($payload['email'] ?? ''));
        $password = (string) ($payload['password'] ?? '');

        if ($prenom === '' || $nom === '' || $email === '' || $password === '') {
            return $this->json(
                ['error' => 'Les champs prénom, nom, email et mot de passe sont requis.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        // Email unique : 422 (contrainte du CdC, comme l'ISBN et le nom de catégorie)
        if ($this->userRepository->findOneBy(['email' => $email]) !== null) {
            return $this->json(
                ['error' => sprintf('Un compte existe déjà avec l’email "%s".', $email)],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $user = new User();
        $user->setPrenom($prenom)
            ->setNom($nom)
            ->setEmail($email)
            ->setRole('ROLE_USER'); // un adhérent n'est jamais créé comme admin
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $this->json($this->serialize($user), Response::HTTP_CREATED);
    }

    /**
     * GET /api/admin/adherents/{id} — fiche d'un adhérent.
     */
    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $user = $this->userRepository->find($id);
        if (!$user instanceof User) {
            return $this->json(['error' => 'Adhérent introuvable.'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($this->serialize($user), Response::HTTP_OK);
    }

    /**
     * PUT/PATCH /api/admin/adherents/{id} — modifier prénom, nom, email.
     */
    #[Route('/{id}', name: 'update', methods: ['PUT', 'PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $user = $this->userRepository->find($id);
        if (!$user instanceof User) {
            return $this->json(['error' => 'Adhérent introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return $this->json(['error' => 'JSON invalide.'], Response::HTTP_BAD_REQUEST);
        }

        if (array_key_exists('prenom', $payload)) {
            $prenom = trim((string) $payload['prenom']);
            if ($prenom === '') {
                return $this->json(['error' => 'Le prénom ne peut pas être vide.'], Response::HTTP_BAD_REQUEST);
            }
            $user->setPrenom($prenom);
        }

        if (array_key_exists('nom', $payload)) {
            $nom = trim((string) $payload['nom']);
            if ($nom === '') {
                return $this->json(['error' => 'Le nom ne peut pas être vide.'], Response::HTTP_BAD_REQUEST);
            }
            $user->setNom($nom);
        }

        if (array_key_exists('email', $payload)) {
            $email = trim((string) $payload['email']);
            if ($email === '') {
                return $this->json(['error' => 'L’email ne peut pas être vide.'], Response::HTTP_BAD_REQUEST);
            }
            // L'email doit rester unique (un autre compte ne doit pas l'utiliser)
            $existant = $this->userRepository->findOneBy(['email' => $email]);
            if ($existant !== null && $existant->getId() !== $user->getId()) {
                return $this->json(
                    ['error' => sprintf('Un compte existe déjà avec l’email "%s".', $email)],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            $user->setEmail($email);
        }

        $this->entityManager->flush();

        return $this->json($this->serialize($user), Response::HTTP_OK);
    }

    /**
     * PATCH /api/admin/adherents/{id}/mot-de-passe — « mot de passe oublié »
     * changé par l'administrateur dans la fiche de l'adhérent (plan, points à clarifier).
     * Body : { "password": "..." }
     */
    #[Route('/{id}/mot-de-passe', name: 'reset_password', methods: ['PATCH'])]
    public function resetPassword(int $id, Request $request): JsonResponse
    {
        $user = $this->userRepository->find($id);
        if (!$user instanceof User) {
            return $this->json(['error' => 'Adhérent introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $payload = json_decode($request->getContent(), true);
        $password = is_array($payload) ? (string) ($payload['password'] ?? '') : '';
        if (strlen($password) < 6) {
            return $this->json(
                ['error' => 'Le nouveau mot de passe doit contenir au moins 6 caractères.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $password));
        $this->entityManager->flush();

        return $this->json(['message' => 'Mot de passe mis à jour.'], Response::HTTP_OK);
    }

    /**
     * DELETE /api/admin/adherents/{id}
     * Règle du CdC : « Supprimer un adhérent avec un historique → refusé,
     * même si tout est rendu » → 409 Conflict.
     */
    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $user = $this->userRepository->find($id);
        if (!$user instanceof User) {
            return $this->json(['error' => 'Adhérent introuvable.'], Response::HTTP_NOT_FOUND);
        }

        // On ne supprime ni soi-même, ni un compte administrateur
        $moi = $this->getUser();
        if ($moi instanceof User && $moi->getId() === $user->getId()) {
            return $this->json(['error' => 'Vous ne pouvez pas supprimer votre propre compte.'], Response::HTTP_CONFLICT);
        }
        if ($user->getRole() === 'ROLE_ADMIN') {
            return $this->json(['error' => 'Impossible de supprimer un compte administrateur.'], Response::HTTP_CONFLICT);
        }

        // Historique d'emprunts (même rendus) → suppression refusée (CdC)
        $nbEmprunts = $this->empruntRepository->count(['user' => $user]);
        if ($nbEmprunts > 0) {
            return $this->json(
                ['error' => sprintf('Cet adhérent a un historique de %d emprunt(s) : suppression refusée (même si tout est rendu).', $nbEmprunts)],
                Response::HTTP_CONFLICT
            );
        }

        $this->entityManager->remove($user);
        $this->entityManager->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * Formatage du JSON (jamais le mot de passe).
     */
    private function serialize(User $user): array
    {
        return [
            'id' => $user->getId(),
            'prenom' => $user->getPrenom(),
            'nom' => $user->getNom(),
            'email' => $user->getUserIdentifier(),
            'role' => $user->getRole(),
            'nbEmprunts' => $this->empruntRepository->count(['user' => $user]),
        ];
    }
}
