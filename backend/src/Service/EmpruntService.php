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
    public const MAX_EMPRUNTS = 3;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly EmpruntRepository $empruntRepository,
    ) {
    }

    public function emprunterLivre(User $user, Book $book): Emprunt
    {
        if ($book->getQuantiteDisponible() <= 0) {
            throw new BusinessRuleConflictException('Aucun exemplaire disponible pour ce livre.');
        }

        $actifs = ['user' => $user, 'dateRetourEffective' => null];
        if ($this->empruntRepository->count($actifs) >= self::MAX_EMPRUNTS) {
            throw new BusinessRuleConflictException('Cet adhérent a déjà 3 emprunts en cours.');
        }
        if ($this->empruntRepository->findOneBy($actifs + ['book' => $book]) !== null) {
            throw new BusinessRuleConflictException('Cet adhérent a déjà un emprunt en cours pour ce livre.');
        }

        $dateEmprunt = new \DateTimeImmutable();
        $emprunt = (new Emprunt())
            ->setBook($book)
            ->setUser($user)
            ->setDateEmprunt($dateEmprunt)
            ->setDateRetourPrevue($dateEmprunt->modify(sprintf('+%d days', self::DUREE_EMPRUNT_JOURS)));

        $book->setQuantiteDisponible($book->getQuantiteDisponible() - 1);

        $this->em->persist($emprunt);
        $this->em->flush();

        return $emprunt;
    }

    public function retournerLivre(Emprunt $emprunt): Emprunt
    {
        if ($emprunt->getDateRetourEffective() !== null) {
            throw new BusinessRuleConflictException('Cet emprunt a déjà été retourné.');
        }

        $emprunt->setDateRetourEffective(new \DateTimeImmutable());

        $book = $emprunt->getBook();
        $book->setQuantiteDisponible(min($book->getQuantiteTotale(), $book->getQuantiteDisponible() + 1));

        $this->em->flush();

        return $emprunt;
    }
}
