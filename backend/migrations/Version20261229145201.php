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
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE book ADD disponible TINYINT NOT NULL, DROP quantite_disponible');
        $this->addSql('ALTER TABLE book ADD CONSTRAINT FK_CBE5A331BCF5E72D FOREIGN KEY (categorie_id) REFERENCES categorie (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE book RENAME INDEX uniq_cbe5a331cc1cf4e6 TO UNIQ_BOOK_ISBN');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_8D93D649E7927C74 ON user (email)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE book DROP FOREIGN KEY FK_CBE5A331BCF5E72D');
        $this->addSql('ALTER TABLE book ADD quantite_disponible INT NOT NULL, DROP disponible');
        $this->addSql('ALTER TABLE book RENAME INDEX uniq_book_isbn TO UNIQ_CBE5A331CC1CF4E6');
        $this->addSql('DROP INDEX UNIQ_8D93D649E7927C74 ON user');
    }
}
