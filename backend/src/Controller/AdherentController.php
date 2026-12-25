<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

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

    #[Route('/{id}', name: 'update', methods: ['PUT'])]
    public function update(
        int $id,
        Request $request,
        UserRepository $users,
        ValidatorInterface $validator,
        EntityManagerInterface $em
    ): JsonResponse {
        $user = $users->findOneBy(['id' => $id, 'role' => 'ROLE_USER']);
        if ($user === null) {
            return $this->json(['error' => 'Adhérent introuvable.'], 404);
        }

        $data = json_decode($request->getContent(), true);
        $rules = new Assert\Collection(fields: [
            'nom' => $this->texte(255),
            'prenom' => $this->texte(100),
            'email' => $this->texte(180, new Assert\Email()),
        ]);
        if (!is_array($data) || count($validator->validate($data, $rules)) > 0) {
            return $this->json(['error' => 'Données invalides.'], 422);
        }

        $autre = $users->findOneBy(['email' => $data['email']]);
        if ($autre !== null && $autre->getId() !== $user->getId()) {
            return $this->json(['error' => 'Cet email est déjà utilisé.'], 422);
        }

        $user->setNom($data['nom'])->setPrenom($data['prenom'])->setEmail($data['email']);
        $em->flush();

        return $this->json($this->serialize($user));
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
    public function delete(
        int $id,
        UserRepository $users,
        \App\Repository\EmpruntRepository $emprunts,
        EntityManagerInterface $em
    ): JsonResponse {
        $user = $users->findOneBy(['id' => $id, 'role' => 'ROLE_USER']);
        if ($user === null) {
            return $this->json(['error' => 'Adhérent introuvable.'], 404);
        }

        // Refusé s'il a un emprunt, en cours ou dans l'historique
        if ($emprunts->count(['user' => $user]) > 0) {
            return $this->json(['error' => 'Suppression impossible : cet adhérent a des emprunts.'], 422);
        }

        $em->remove($user);
        $em->flush();

        return $this->json(['message' => 'Adhérent supprimé.']);
    }
    // Champ texte obligatoire, avec une longueur maximale
    private function texte(int $max, Assert\Email ...$extra): Assert\Sequentially
    {
        return new Assert\Sequentially([
            new Assert\Type('string'),
            new Assert\NotBlank(normalizer: 'trim'),
            new Assert\Length(max: $max),
            ...$extra,
        ]);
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