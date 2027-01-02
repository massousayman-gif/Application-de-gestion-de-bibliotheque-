<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261229145201 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Stock : quantite_disponible, ISBN et email uniques';
    }

    // Chaque opération vérifie l'état de la base : l'ancienne version de cette
    // migration a pu s'arrêter au milieu.
    public function up(Schema $schema): void
    {
        $book = $schema->getTable('book');

        if (!$book->hasColumn('quantite_disponible')) {
            $this->addSql('ALTER TABLE book ADD quantite_disponible INT NOT NULL');
        }
        if ($book->hasColumn('disponible')) {
            $this->addSql('ALTER TABLE book DROP disponible');
        }
        $this->addSql('UPDATE book b SET quantite_disponible = GREATEST(0, b.quantite_totale - (SELECT COUNT(*) FROM emprunt e WHERE e.book_id = b.id AND e.date_retour_effective IS NULL))');

        if ($book->hasIndex('uniq_cbe5a331cc1cf4e6')) {
            $this->addSql('ALTER TABLE book RENAME INDEX uniq_cbe5a331cc1cf4e6 TO UNIQ_BOOK_ISBN');
        }
        if (!$schema->getTable('user')->hasIndex('UNIQ_8D93D649E7927C74')) {
            $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D649E7927C74 ON user (email)');
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX UNIQ_8D93D649E7927C74 ON user');
        $this->addSql('ALTER TABLE book RENAME INDEX UNIQ_BOOK_ISBN TO uniq_cbe5a331cc1cf4e6');
    }
}
