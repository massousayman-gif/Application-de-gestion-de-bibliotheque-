<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261225162255 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE book ADD quantite_disponible INT NOT NULL, DROP disponible, CHANGE annee_publication quantite_totale INT NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CBE5A331CC1CF4E6 ON book (isbn)');
        $this->addSql('ALTER TABLE emprunt ADD book_id INT NOT NULL, DROP statut, CHANGE many_to_one date_retour_prevue DATETIME NOT NULL, CHANGE date_retour date_retour_effective DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE emprunt ADD CONSTRAINT FK_364071D716A2B381 FOREIGN KEY (book_id) REFERENCES book (id)');
        $this->addSql('CREATE INDEX IDX_364071D716A2B381 ON emprunt (book_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_CBE5A331CC1CF4E6 ON book');
        $this->addSql('ALTER TABLE book ADD annee_publication INT NOT NULL, ADD disponible TINYINT NOT NULL, DROP quantite_totale, DROP quantite_disponible');
        $this->addSql('ALTER TABLE emprunt DROP FOREIGN KEY FK_364071D716A2B381');
        $this->addSql('DROP INDEX IDX_364071D716A2B381 ON emprunt');
        $this->addSql('ALTER TABLE emprunt ADD statut VARCHAR(20) NOT NULL, DROP book_id, CHANGE date_retour_effective date_retour DATETIME DEFAULT NULL, CHANGE date_retour_prevue many_to_one DATETIME NOT NULL');
    }
}
