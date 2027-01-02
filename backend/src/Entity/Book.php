<?php

namespace App\Entity;

use App\Repository\BookRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BookRepository::class)]
#[ORM\Table(name: 'book')]
#[ORM\UniqueConstraint(name: 'UNIQ_BOOK_ISBN', fields: ['isbn'])]
#[UniqueEntity(fields: ['isbn'], message: 'Cet ISBN existe déjà.')]
class Book
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: 'Le titre est obligatoire.')]
    #[Assert\Length(max: 255, maxMessage: 'Le titre ne doit pas dépasser 255 caractères.')]
    private ?string $titre = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "L'auteur est obligatoire.")]
    #[Assert\Length(max: 255, maxMessage: "L'auteur ne doit pas dépasser 255 caractères.")]
    private ?string $auteur = null;

    #[ORM\Column(length: 20, unique: true)]
    #[Assert\NotBlank(message: "L'ISBN est obligatoire.")]
    #[Assert\Regex(
        pattern: '/^(97(8|9))?\d{9}[\dX]$/i',
        message: 'ISBN invalide (10 ou 13 caractères).'
    )]
    private ?string $isbn = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero(message: 'La quantité totale doit être supérieure ou égale à 0.')]
    private int $quantiteTotale = 1;

    #[ORM\Column]
    #[Assert\PositiveOrZero(message: 'La quantité totale est inférieure au nombre d’exemplaires empruntés.')]
    private int $quantiteDisponible = 1;

    #[ORM\ManyToOne(targetEntity: Categorie::class, inversedBy: 'books')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Categorie $categorie = null;

    /**
     * @var Collection<int, Emprunt>
     */
    #[ORM\OneToMany(targetEntity: Emprunt::class, mappedBy: 'book')]
    private Collection $emprunts;

    public function __construct()
    {
        $this->emprunts = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): self
    {
        $this->titre = trim($titre);

        return $this;
    }

    public function getAuteur(): ?string
    {
        return $this->auteur;
    }

    public function setAuteur(string $auteur): self
    {
        $this->auteur = trim($auteur);

        return $this;
    }

    public function getIsbn(): ?string
    {
        return $this->isbn;
    }

    public function setIsbn(string $isbn): self
    {
        $this->isbn = strtoupper(preg_replace('/[^0-9X]/i', '', trim($isbn)));

        return $this;
    }

    public function getQuantiteTotale(): int
    {
        return $this->quantiteTotale;
    }

    public function setQuantiteTotale(int $quantiteTotale): self
    {
        $this->quantiteTotale = $quantiteTotale;
        return $this;
    }

    public function getQuantiteDisponible(): int
    {
        return $this->quantiteDisponible;
    }

    public function setQuantiteDisponible(int $quantiteDisponible): self
    {
        $this->quantiteDisponible = $quantiteDisponible;

        return $this;
    }

    public function isDisponible(): bool
    {
        return $this->quantiteDisponible > 0;
    }

    public function getCategorie(): ?Categorie
    {
        return $this->categorie;
    }

    public function setCategorie(?Categorie $categorie): self
    {
        $this->categorie = $categorie;

        return $this;
    }

    /**
     * @return Collection<int, Emprunt>
     */
    public function getEmprunts(): Collection
    {
        return $this->emprunts;
    }

    public function addEmprunt(Emprunt $emprunt): self
    {
        if (!$this->emprunts->contains($emprunt)) {
            $this->emprunts->add($emprunt);
            $emprunt->setBook($this);
        }

        return $this;
    }

    public function removeEmprunt(Emprunt $emprunt): self
    {
        if ($this->emprunts->removeElement($emprunt) && $emprunt->getBook() === $this) {
            $emprunt->setBook(null);
        }

        return $this;
    }
}

