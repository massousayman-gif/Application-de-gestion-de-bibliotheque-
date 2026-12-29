<?php

namespace App\Entity;

use App\Repository\EmpruntRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Entité Emprunt — champs conformes au CdC :
 * id, utilisateur, livre, date d'emprunt, date de retour prévue, date de retour réelle.
 * Le statut n'est PAS stocké : il est calculé à la lecture (voir getStatut()).
 */
#[ORM\Entity(repositoryClass: EmpruntRepository::class)]
class Emprunt
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateEmprunt = null;

    /**
     * Date de retour prévue = date d'emprunt + 14 jours (règle CdC).
     */
    #[ORM\Column]
    private ?\DateTimeImmutable $dateRetourPrevue = null;

    /**
     * Date de retour réelle : null tant que le livre n'est pas restitué.
     */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateRetourEffective = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: Book::class, inversedBy: 'emprunts')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Book $book = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateEmprunt(): ?\DateTimeImmutable
    {
        return $this->dateEmprunt;
    }

    public function setDateEmprunt(\DateTimeImmutable $dateEmprunt): static
    {
        $this->dateEmprunt = $dateEmprunt;

        return $this;
    }

    public function getDateRetourPrevue(): ?\DateTimeImmutable
    {
        return $this->dateRetourPrevue;
    }

    public function setDateRetourPrevue(\DateTimeImmutable $dateRetourPrevue): static
    {
        $this->dateRetourPrevue = $dateRetourPrevue;

        return $this;
    }

    public function getDateRetourEffective(): ?\DateTimeImmutable
    {
        return $this->dateRetourEffective;
    }

    public function setDateRetourEffective(?\DateTimeImmutable $dateRetourEffective): static
    {
        $this->dateRetourEffective = $dateRetourEffective;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getBook(): ?Book
    {
        return $this->book;
    }

    public function setBook(?Book $book): static
    {
        $this->book = $book;

        return $this;
    }

    /**
     * Statut CALCULÉ à la lecture (jamais stocké) — proposition du plan :
     *  - "retourne"  si le retour réel est rempli
     *  - "en_retard" si la date du jour dépasse la date de retour prévue
     *  - "en_cours"  sinon
     *
     * Comparaison de DATES uniquement (pas d'heures) — règle du plan.
     */
    public function getStatut(): string
    {
        if ($this->dateRetourEffective !== null) {
            return 'retourne';
        }

        $aujourdhui = new \DateTimeImmutable('today');

        if ($this->dateRetourPrevue !== null && $aujourdhui > $this->dateRetourPrevue->setTime(0, 0)) {
            return 'en_retard';
        }

        return 'en_cours';
    }
}
