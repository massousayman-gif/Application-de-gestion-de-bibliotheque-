<?php

namespace App\Service;

use App\Entity\Book;
use App\Entity\Emprunt;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service métier dédié aux emprunts :
 * Isoler les règles (stock, durée, retard) hors du contrôleur permet
 * de réutiliser cette logique facilement et de garder le contrôleur léger.
 */
class EmpruntService
{
    public function __construct(
        private EntityManagerInterface $entityManager // Point d'entrée Doctrine pour persist/flush en base
    ) {
    }

    /**
     * Crée un emprunt et décrémente le stock disponible du livre.
     *
     * @param int $dureeJours Durée par défaut de 14 jours
     * @throws \DomainException Si aucun exemplaire n'est disponible
     */
    public function emprunterLivre(User $user, Book $book, int $dureeJours = 14): Emprunt
    {
        // Règle métier : impossible d'emprunter si le stock est épuisé
        if ($book->getQuantiteDisponible() <= 0) {
            throw new \DomainException('Ce livre n\'est plus disponible pour le moment.');
        }

        // Date immuable pour éviter les effets de bord lors des comparaisons
        $now = new \DateTimeImmutable();
        $dateRetourPrevue = $now->modify("+{$dureeJours} days");

        // Hydratation de l'entité Emprunt et liaison relationnelle User / Book
        $emprunt = new Emprunt();
        $emprunt->setUser($user);
        $emprunt->setBook($book);
        $emprunt->setDateEmprunt($now);
        $emprunt->setDateRetourPrevue($dateRetourPrevue);
        $emprunt->setStatut('en_cours');

        // Mise à jour du stock côté Book
        $book->setQuantiteDisponible($book->getQuantiteDisponible() - 1);

        // Enregistrement en base (INSERT Emprunt + UPDATE Book)
        $this->entityManager->persist($emprunt);
        $this->entityManager->flush();

        return $emprunt;
    }

    /**
     * Clôture un emprunt, détecte un éventuel retard et réincrémente le stock.
     *
     * @throws \DomainException Si l'emprunt a déjà été retourné
     */
    public function retournerLivre(Emprunt $emprunt): Emprunt
    {
        // Empêche un double retour qui fausserait le stock
        if ($emprunt->getDateRetourEffective() !== null) {
            throw new \DomainException('Cet emprunt a déjà été retourné.');
        }

        $now = new \DateTimeImmutable();
        $emprunt->setDateRetourEffective($now);

        // Comparaison entre date effective et date prévue pour déterminer le statut
        if ($emprunt->getDateRetourPrevue() !== null && $now > $emprunt->getDateRetourPrevue()) {
            $emprunt->setStatut('en_retard');
        } else {
            $emprunt->setStatut('retourne');
        }

        // Restitution de l'exemplaire au catalogue
        $book = $emprunt->getBook();
        if ($book !== null) {
            $book->setQuantiteDisponible($book->getQuantiteDisponible() + 1);
        }

        $this->entityManager->flush();

        return $emprunt;
    }
}
