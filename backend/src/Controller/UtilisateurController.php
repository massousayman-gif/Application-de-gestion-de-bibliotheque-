<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Liste des adhérents — utilisée par le formulaire « nouvel emprunt »
 * de l'admin (sélection de l'adhérent qui emprunte).
 */
#[Route('/api/admin/utilisateurs', name: 'api_admin_utilisateurs_')]
#[IsGranted('ROLE_ADMIN')]
class UtilisateurController extends AbstractController
{
    public function __construct(private UserRepository $userRepository)
    {
    }

    /**
     * GET /api/admin/utilisateurs — tous les adhérents (sans le mot de passe).
     */
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $users = $this->userRepository->findAll();

        $data = array_map(static fn(User $u): array => [
            'id' => $u->getId(),
            'prenom' => $u->getPrenom(),
            'nom' => $u->getNom(),
            'email' => $u->getUserIdentifier(),
            'role' => $u->getRole(),
        ], $users);

        usort($data, static fn(array $a, array $b): int => $a['id'] <=> $b['id']);

        return $this->json($data, Response::HTTP_OK);
    }
}
