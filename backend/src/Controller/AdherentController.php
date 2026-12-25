<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/admin/adherents', name: 'api_adherents_')]
#[IsGranted('ROLE_ADMIN')]
class AdherentController extends AbstractController
{
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(UserRepository $users): JsonResponse
    {
        $adherents = $users->findBy(['role' => 'ROLE_USER'], ['nom' => 'ASC']);

        return $this->json(['data' => array_map($this->serialize(...), $adherents)]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    public function show(int $id, UserRepository $users): JsonResponse
    {
        $user = $users->findOneBy(['id' => $id, 'role' => 'ROLE_USER']);
        if ($user === null) {
            return $this->json(['error' => 'Adhérent introuvable.'], 404);
        }

        return $this->json($this->serialize($user));
    }

    // Le mot de passe n'est jamais renvoyé
    private function serialize(User $user): array
    {
        return [
            'id' => $user->getId(),
            'nom' => $user->getNom(),
            'prenom' => $user->getPrenom(),
            'email' => $user->getEmail(),
        ];
    }
}