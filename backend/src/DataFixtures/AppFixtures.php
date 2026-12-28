<?php

namespace App\DataFixtures;

use App\Entity\Book;
use App\Entity\Categorie;
use App\Entity\Emprunt;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Données de test pour la démonstration :
 *  - 4 catégories, 10 livres (dont 1 en rupture de stock)
 *  - 1 admin + 3 adhérents
 *  - 5 emprunts : en cours, en retard, retournés (dont 1 rendu en retard)
 */
class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // ============ CATÉGORIES ============
        $litterature = (new Categorie())->setNom('Littérature');
        $informatique = (new Categorie())->setNom('Informatique');
        $histoire = (new Categorie())->setNom('Histoire');
        $sciences = (new Categorie())->setNom('Sciences');

        foreach ([$litterature, $informatique, $histoire, $sciences] as $categorie) {
            $manager->persist($categorie);
        }

        // ============ LIVRES ============
        // [titre, auteur, isbn, quantité totale, quantité disponible, catégorie]
        $livresData = [
            ['Le Petit Prince', 'Antoine de Saint-Exupéry', '9782070612758', 3, 2, $litterature],
            ['1984', 'George Orwell', '9782070360024', 2, 1, $litterature],
            ['Clean Code', 'Robert C. Martin', '9780132350884', 4, 4, $informatique],
            ['Symfony: The Fast Track', 'Fabien Potencier', '9782958975111', 2, 2, $informatique],
            ["L'Étranger", 'Albert Camus', '9782070360828', 3, 3, $litterature],
            ['Sapiens', 'Yuval Noah Harari', '9782226257015', 2, 1, $histoire],
            ['Les Misérables', 'Victor Hugo', '9782253096337', 1, 0, $litterature], // rupture de stock
            ['Introduction à la algorithmique', 'Thomas Cormen', '9782744070365', 2, 2, $informatique],
            ['Cosmos', 'Carl Sagan', '9782081376441', 2, 2, $sciences],
            ['Une brève histoire du temps', 'Stephen Hawking', '97820813764411', 2, 2, $sciences],
        ];

        $livres = [];
        foreach ($livresData as [$titre, $auteur, $isbn, $totale, $disponible, $categorie]) {
            $livre = new Book();
            $livre->setTitre($titre);
            $livre->setAuteur($auteur);
            $livre->setIsbn($isbn);
            $livre->setQuantiteTotale($totale);
            $livre->setQuantiteDisponible($disponible);
            $livre->setCategorie($categorie);
            $manager->persist($livre);
            $livres[] = $livre;
        }

        // ============ UTILISATEURS ============
        // Mot de passe haché avec password_hash() : jamais en clair en base
        $admin = new User();
        $admin->setEmail('admin@biblio.ma');
        $admin->setPassword(password_hash('Admin123!', PASSWORD_DEFAULT));
        $admin->setNom('El Mansouri');
        $admin->setPrenom('Admin');
        $admin->setRole('ROLE_ADMIN');

        $imad = new User();
        $imad->setEmail('imad@emsi.ma');
        $imad->setPassword(password_hash('Adherent123!', PASSWORD_DEFAULT));
        $imad->setNom('Chibane');
        $imad->setPrenom('Imad');
        $imad->setRole('ROLE_USER');

        $anass = new User();
        $anass->setEmail('anass@emsi.ma');
        $anass->setPassword(password_hash('Adherent123!', PASSWORD_DEFAULT));
        $anass->setNom('Rhizal');
        $anass->setPrenom('Anass');
        $anass->setRole('ROLE_USER');

        $aymen = new User();
        $aymen->setEmail('aymen@emsi.ma');
        $aymen->setPassword(password_hash('Adherent123!', PASSWORD_DEFAULT));
        $aymen->setNom('Massous');
        $aymen->setPrenom('Aymen');
        $aymen->setRole('ROLE_USER');

        foreach ([$admin, $imad, $anass, $aymen] as $user) {
            $manager->persist($user);
        }

        // ============ EMPRUNTS ============
        // Règles CdC : durée 14 jours, statut calculé à la lecture

        // 1. En cours (emprunté le 20/12, retour prévu le 03/01)
        $manager->persist(
            (new Emprunt())
                ->setUser($imad)
                ->setBook($livres[0])
                ->setDateEmprunt(new \DateTimeImmutable('2026-12-20'))
                ->setDateRetourPrevue(new \DateTimeImmutable('2027-01-03'))
        );

        // 2. En cours (emprunté le 23/12, retour prévu le 06/01)
        $manager->persist(
            (new Emprunt())
                ->setUser($anass)
                ->setBook($livres[1])
                ->setDateEmprunt(new \DateTimeImmutable('2026-12-23'))
                ->setDateRetourPrevue(new \DateTimeImmutable('2027-01-06'))
        );

        // 3. EN RETARD (emprunté le 05/12, retour prévu le 19/12, jamais rendu → retard le 20/12)
        $manager->persist(
            (new Emprunt())
                ->setUser($aymen)
                ->setBook($livres[5])
                ->setDateEmprunt(new \DateTimeImmutable('2026-12-05'))
                ->setDateRetourPrevue(new \DateTimeImmutable('2026-12-19'))
        );

        // 4. Retourné à temps (rendu le 22/12 avant le 24/12)
        $manager->persist(
            (new Emprunt())
                ->setUser($imad)
                ->setBook($livres[2])
                ->setDateEmprunt(new \DateTimeImmutable('2026-12-10'))
                ->setDateRetourPrevue(new \DateTimeImmutable('2026-12-24'))
                ->setDateRetourEffective(new \DateTimeImmutable('2026-12-22'))
        );

        // 5. Retourné avec retard (rendu le 20/12 après le 12/12)
        $manager->persist(
            (new Emprunt())
                ->setUser($anass)
                ->setBook($livres[4])
                ->setDateEmprunt(new \DateTimeImmutable('2026-11-28'))
                ->setDateRetourPrevue(new \DateTimeImmutable('2026-12-12'))
                ->setDateRetourEffective(new \DateTimeImmutable('2026-12-20'))
        );

        // 6. EN RETARD : Les Misérables (prévu le 15/12, retard dès le 16/12)
        $manager->persist(
            (new Emprunt())
                ->setUser($aymen)
                ->setBook($livres[6])
                ->setDateEmprunt(new \DateTimeImmutable('2026-12-01'))
                ->setDateRetourPrevue(new \DateTimeImmutable('2026-12-15'))
        );
        $manager->flush();
    }
}
