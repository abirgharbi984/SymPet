<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260517000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création de la table notification_client pour les alertes clients (promo, nouveau produit)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('
            CREATE TABLE notification_client (
                id                INT AUTO_INCREMENT NOT NULL,
                user_id           INT NOT NULL,
                type              VARCHAR(30)  NOT NULL,
                message           VARCHAR(255) NOT NULL,
                lu                TINYINT(1)   NOT NULL DEFAULT 0,
                created_at        DATETIME     NOT NULL,
                lien_produit_slug VARCHAR(255) DEFAULT NULL,
                PRIMARY KEY(id),
                INDEX IDX_NOTIF_CLIENT_USER (user_id),
                CONSTRAINT FK_NOTIF_CLIENT_USER
                    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        ');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE notification_client');
    }
}
