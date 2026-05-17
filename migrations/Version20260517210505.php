<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260517210505 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE notification (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(255) NOT NULL, message VARCHAR(255) NOT NULL, lu TINYINT NOT NULL, created_at DATETIME NOT NULL, contexte JSON DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE notification_client (id INT AUTO_INCREMENT NOT NULL, type VARCHAR(255) NOT NULL, message VARCHAR(255) NOT NULL, lu TINYINT NOT NULL, created_at DATETIME NOT NULL, lien_produit_slug VARCHAR(255) DEFAULT NULL, user_id INT NOT NULL, INDEX IDX_3E3FA08A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE notification_client ADD CONSTRAINT FK_3E3FA08A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE produit CHANGE slug slug VARCHAR(255) NOT NULL, CHANGE image image VARCHAR(255) NOT NULL, CHANGE created_at created_at DATE NOT NULL, CHANGE updated_at updated_at DATE NOT NULL, CHANGE categorie_id categorie_id INT NOT NULL');
        $this->addSql('ALTER TABLE user ADD prenom VARCHAR(100) DEFAULT NULL, ADD nom VARCHAR(100) DEFAULT NULL, ADD adresse VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE notification_client DROP FOREIGN KEY FK_3E3FA08A76ED395');
        $this->addSql('DROP TABLE notification');
        $this->addSql('DROP TABLE notification_client');
        $this->addSql('ALTER TABLE produit CHANGE slug slug VARCHAR(255) DEFAULT NULL, CHANGE image image VARCHAR(255) DEFAULT NULL, CHANGE created_at created_at DATE DEFAULT NULL, CHANGE updated_at updated_at DATE DEFAULT NULL, CHANGE categorie_id categorie_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE user DROP prenom, DROP nom, DROP adresse');
    }
}
