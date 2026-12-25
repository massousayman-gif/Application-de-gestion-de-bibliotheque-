<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Points d'entrée de l'authentification JWT :
 *
 *  1. POST /api/login_check  { "email": "...", "password": "..." }
 *     → géré par json_login (security.yaml), renvoie { "token": "..." }
 *
 *  2. GET /api/me  (header: Authorization: Bearer <token>)
 *     → renvoie le profil de l'utilisateur connecté
 */
class SecurityController extends AbstractController
{
    /**
     * Point d'entrée du formulaire de connexion (json_login).
     * La requête POST { "email": "...", "password": "..." } est traitée
     * par le firewall (security.yaml) qui renvoie { "token": "..." }.
     * Ce handler reste vide : il n'est jamais atteint en cas de succès.
     */
    #[Route('/api/login_check', name: 'api_login_check', methods: ['POST'])]
    public function loginCheck(): void
    {
    }

    /**
     * Profil de l'utilisateur connecté — sert au frontend à connaître
     * le nom et le rôle de la personne après connexion.
     */
    #[Route('/api/me', name: 'api_me', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function me(): JsonResponse
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        return $this->json([
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'nom' => $user->getNom(),
            'prenom' => $user->getPrenom(),
            'roles' => $user->getRoles(),
        ]);
    }
}
