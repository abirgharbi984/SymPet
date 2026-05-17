<?php
declare(strict_types=1);
namespace DoctrineMigrations;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260517211303 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add prenom, nom, adresse to user';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user ADD prenom VARCHAR(100) DEFAULT NULL, ADD nom VARCHAR(100) DEFAULT NULL, ADD adresse VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE user DROP prenom, DROP nom, DROP adresse');
    }
}