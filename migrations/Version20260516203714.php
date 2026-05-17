<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260516203714 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commande ADD confirmation_token VARCHAR(64) DEFAULT NULL, ADD confirme_par_email TINYINT NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_6EEAA67DC05FB297 ON commande (confirmation_token)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP INDEX UNIQ_6EEAA67DC05FB297 ON commande');
        $this->addSql('ALTER TABLE commande DROP confirmation_token, DROP confirme_par_email');
    }
}
