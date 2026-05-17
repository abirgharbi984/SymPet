<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260517225210 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commande CHANGE confirme_par_email confirme_par_email TINYINT NOT NULL');
        $this->addSql('ALTER TABLE commande RENAME INDEX confirmation_token TO UNIQ_6EEAA67DC05FB297');
        $this->addSql('ALTER TABLE notification CHANGE type type VARCHAR(255) NOT NULL, CHANGE lu lu TINYINT NOT NULL');
        $this->addSql('ALTER TABLE notification_client CHANGE type type VARCHAR(255) NOT NULL, CHANGE lu lu TINYINT NOT NULL');
        $this->addSql('ALTER TABLE notification_client RENAME INDEX idx_notif_client_user TO IDX_3E3FA08A76ED395');
        $this->addSql('ALTER TABLE user ADD prenom VARCHAR(100) DEFAULT NULL, ADD nom VARCHAR(100) DEFAULT NULL, ADD adresse VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commande CHANGE confirme_par_email confirme_par_email TINYINT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE commande RENAME INDEX uniq_6eeaa67dc05fb297 TO confirmation_token');
        $this->addSql('ALTER TABLE notification CHANGE type type VARCHAR(30) NOT NULL, CHANGE lu lu TINYINT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE notification_client CHANGE type type VARCHAR(30) NOT NULL, CHANGE lu lu TINYINT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE notification_client RENAME INDEX idx_3e3fa08a76ed395 TO IDX_NOTIF_CLIENT_USER');
        $this->addSql('ALTER TABLE user DROP prenom, DROP nom, DROP adresse');
    }
}
