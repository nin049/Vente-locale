<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20250814134028 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute le champ created_at à la table utilisateur';
    }

    public function up(Schema $schema): void
    {
        // Ajouter la colonne created_at comme nullable
        $this->addSql('ALTER TABLE utilisateur ADD COLUMN created_at DATETIME DEFAULT NULL');
        
        // Mettre à jour les utilisateurs existants avec une date par défaut (maintenant)
        $this->addSql('UPDATE utilisateur SET created_at = datetime("now") WHERE created_at IS NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__utilisateur AS SELECT id, avis_id, adresse_id, nom, prenom, email, password FROM utilisateur');
        $this->addSql('DROP TABLE utilisateur');
        $this->addSql('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, avis_id INTEGER DEFAULT NULL, adresse_id INTEGER DEFAULT NULL, nom VARCHAR(255) NOT NULL, prenom VARCHAR(255) NOT NULL, email VARCHAR(255) NOT NULL, password VARCHAR(255) NOT NULL, CONSTRAINT FK_1D1C63B3197E709F FOREIGN KEY (avis_id) REFERENCES avis (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_1D1C63B34DE7DC5C FOREIGN KEY (adresse_id) REFERENCES adresse (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO utilisateur (id, avis_id, adresse_id, nom, prenom, email, password) SELECT id, avis_id, adresse_id, nom, prenom, email, password FROM __temp__utilisateur');
        $this->addSql('DROP TABLE __temp__utilisateur');
        $this->addSql('CREATE INDEX IDX_1D1C63B3197E709F ON utilisateur (avis_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_1D1C63B34DE7DC5C ON utilisateur (adresse_id)');
    }
}
