<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260517000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création de la table notification pour les alertes admin';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('
            CREATE TABLE notification (
                id         INT AUTO_INCREMENT NOT NULL,
                type       VARCHAR(30)  NOT NULL,
                message    VARCHAR(255) NOT NULL,
                lu         TINYINT(1)   NOT NULL DEFAULT 0,
                created_at DATETIME     NOT NULL,
                contexte   JSON         DEFAULT NULL,
                PRIMARY KEY(id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        ');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE notification');
    }
}
