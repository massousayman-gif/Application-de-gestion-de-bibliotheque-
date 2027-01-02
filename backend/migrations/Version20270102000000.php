<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20270102000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Retour de quantite_disponible';
    }

    public function up(Schema $schema): void
    {
        $book = $schema->getTable('book');

        if (!$book->hasColumn('quantite_disponible')) {
            $this->addSql('ALTER TABLE book ADD quantite_disponible INT NOT NULL');
        }
        if ($book->hasColumn('disponible')) {
            $this->addSql('ALTER TABLE book DROP disponible');
        }
        // Stock = total - emprunts pas encore rendus
        $this->addSql('UPDATE book b SET quantite_disponible = GREATEST(0, b.quantite_totale - (SELECT COUNT(*) FROM emprunt e WHERE e.book_id = b.id AND e.date_retour_effective IS NULL))');
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException();
    }
}