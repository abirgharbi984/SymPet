<?php

namespace App\Enum;

enum TypeNotification: string
{
    case RUPTURE_STOCK    = 'rupture_stock';
    case NOUVEAU_CLIENT   = 'nouveau_client';
    case COMMANDE_ANNULEE = 'commande_annulee';

    public function label(): string
    {
        return match($this) {
            self::RUPTURE_STOCK    => 'Rupture de stock',
            self::NOUVEAU_CLIENT   => 'Nouveau client',
            self::COMMANDE_ANNULEE => 'Commande annulée',
        };
    }

    public function icone(): string
    {
        return match($this) {
            self::RUPTURE_STOCK    => '📦',
            self::NOUVEAU_CLIENT   => '👤',
            self::COMMANDE_ANNULEE => '❌',
        };
    }

    public function couleur(): string
    {
        return match($this) {
            self::RUPTURE_STOCK    => 'danger',
            self::NOUVEAU_CLIENT   => 'success',
            self::COMMANDE_ANNULEE => 'warning',
        };
    }
}