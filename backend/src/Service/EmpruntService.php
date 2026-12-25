<?php

namespace App\Service;

use App\Entity\Book;
use App\Entity\Emprunt;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class EmpruntService
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Crée un emprunt si le livre est disponible et décrémente le stock.
     */
    public function emprunterLivre(User $user, Book $book, int $dureeJours = 14): Emprunt
    {
        if ($book->getQuantiteDisponible() <= 0) {
            throw new \DomainException('Ce livre n\'est plus disponible pour le moment.');
        }

        $now = new \DateTimeImmutable();
        $dateRetourPrevue = $now->modify("+{$dureeJours} days");

        $emprunt = new Emprunt();
        $emprunt->setUser($user);
        $emprunt->setBook($book);
        $emprunt->setDateEmprunt($now);
        $emprunt->setDateRetourPrevue($dateRetourPrevue);
        $emprunt->setStatut('en_cours');

        $book->setQuantiteDisponible($book->getQuantiteDisponible() - 1);

        $this->entityManager->persist($emprunt);
        $this->entityManager->flush();

        return $emprunt;
    }

    /**
     * Enregistre le retour d'un livre et réincrémente le stock.
     */
    public function retournerLivre(Emprunt $emprunt): Emprunt
    {
        if ($emprunt->getDateRetourEffective() !== null) {
            throw new \DomainException('Cet emprunt a déjà été retourné.');
        }

        $now = new \DateTimeImmutable();
        $emprunt->setDateRetourEffective($now);

        if ($emprunt->getDateRetourPrevue() !== null && $now > $emprunt->getDateRetourPrevue()) {
            $emprunt->setStatut('en_retard');
        } else {
            $emprunt->setStatut('retourne');
        }

        $book = $emprunt->getBook();
        if ($book !== null) {
            $book->setQuantiteDisponible($book->getQuantiteDisponible() + 1);
        }

        $this->entityManager->flush();

        return $emprunt;
    }
}
