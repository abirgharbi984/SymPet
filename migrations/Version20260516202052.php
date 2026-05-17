<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260516202052 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE avis RENAME INDEX idx_avis_user TO IDX_8F91ABF0A76ED395');
        $this->addSql('ALTER TABLE avis RENAME INDEX idx_avis_produit TO IDX_8F91ABF0F347EFB');
        $this->addSql('ALTER TABLE user ADD reset_token VARCHAR(100) DEFAULT NULL, ADD reset_token_expires_at DATETIME DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE avis RENAME INDEX idx_8f91abf0a76ed395 TO IDX_avis_user');
        $this->addSql('ALTER TABLE avis RENAME INDEX idx_8f91abf0f347efb TO IDX_avis_produit');
        $this->addSql('ALTER TABLE user DROP reset_token, DROP reset_token_expires_at');
    }
}
