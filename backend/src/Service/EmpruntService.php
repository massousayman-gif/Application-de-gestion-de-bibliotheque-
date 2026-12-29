<?php

namespace App\Service;

use App\Entity\Book;
use App\Entity\Emprunt;
use App\Entity\User;
use App\Exception\BusinessRuleConflictException;
use App\Repository\EmpruntRepository;
use Doctrine\ORM\EntityManagerInterface;

class EmpruntService
{
    public const DUREE_EMPRUNT_JOURS = 14;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly EmpruntRepository $empruntRepository,
    ) {
    }

    public function creerEmprunt(Book $book, User $user): Emprunt
    {
        $empruntsActifs = $this->empruntRepository->count([
            'book' => $book,
            'dateRetourEffective' => null,
        ]);

        $stockRestant = $book->getQuantiteTotale() - $empruntsActifs;
        if (!$book->isDisponible() || $stockRestant <= 0) {
            throw new BusinessRuleConflictException('Aucun exemplaire disponible pour ce livre.');
        }

        $doublon = $this->empruntRepository->findOneBy([
            'book' => $book,
            'user' => $user,
            'dateRetourEffective' => null,
        ]);
        if ($doublon !== null) {
            throw new BusinessRuleConflictException('Vous avez déjà un emprunt actif pour ce livre.');
        }

        $dateEmprunt = new \DateTimeImmutable();
        $dateRetourPrevue = $dateEmprunt->modify(sprintf('+%d days', self::DUREE_EMPRUNT_JOURS));

        $emprunt = (new Emprunt())
            ->setBook($book)
            ->setUser($user)
            ->setDateEmprunt($dateEmprunt)
            ->setDateRetourPrevue($dateRetourPrevue);

        $book->setDisponible(($stockRestant - 1) > 0);

        $this->em->persist($emprunt);
        $this->em->flush();

        return $emprunt;
    }

    public function retournerEmprunt(Emprunt $emprunt): Emprunt
    {
        if ($emprunt->getDateRetourEffective() !== null) {
            throw new BusinessRuleConflictException('Cet emprunt a déjà été retourné.');
        }

        $emprunt->setDateRetourEffective(new \DateTimeImmutable());

        $book = $emprunt->getBook();
        if ($book !== null && $book->getQuantiteTotale() > 0) {
            $book->setDisponible(true);
        }

        $this->em->flush();

        return $emprunt;
    }
}
