<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Entité Utilisateur — implémente UserInterface pour que Symfony Security
 * (et donc l'authentification JWT via Lexik) puisse l'authentifier.
 *
 * - Identifiant = email (getSalt n'est plus nécessaire depuis Symfony 6)
 * - Le rôle unique stocké en base (ROLE_ADMIN / ROLE_USER) est retourné par getRoles()
 * - Le mot de passe est stocké HACHÉ (password_hash dans les fixtures)
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private ?string $email = null;

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 255)]
    private ?string $nom = null;

    #[ORM\Column(length: 100)]
    private ?string $prenom = null;

    #[ORM\Column(length: 20)]
    private ?string $role = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * Identifiant de connexion : l'email (utilisé par json_login + JWT).
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(string $role): static
    {
        $this->role = $role;

        return $this;
    }

    /**
     * Rôles retournés au système de sécurité.
     * La base contient un seul rôle ("ROLE_ADMIN" ou "ROLE_USER") :
     * on le retourne sous forme de tableau (contrat de UserInterface).
     */
    public function getRoles(): array
    {
        $roles = [$this->role ?? 'ROLE_USER'];
        // ROLE_ADMIN implique toujours ROLE_USER
        if (in_array('ROLE_ADMIN', $roles, true) && !in_array('ROLE_USER', $roles, true)) {
            $roles[] = 'ROLE_USER';
        }

        return array_unique($roles);
    }

    /**
     * Efface les données sensibles après authentification (méthode obligatoire,
     * ici il n'y a pas d'attribut éphémère à nettoyer).
     */
    public function eraseCredentials(): void
    {
    }
}
