<?php

namespace App\Enum;

enum TypeNotificationClient: string
{
    case NOUVEAU_PRODUIT = 'nouveau_produit';
    case PROMO           = 'promo';

    public function label(): string
    {
        return match($this) {
            self::NOUVEAU_PRODUIT => 'Nouveau produit',
            self::PROMO           => 'Promotion',
        };
    }

    public function icone(): string
    {
        return match($this) {
            self::NOUVEAU_PRODUIT => '🆕',
            self::PROMO           => '🏷️',
        };
    }

    public function couleur(): string
    {
        return match($this) {
            self::NOUVEAU_PRODUIT => '#4a7c59',
            self::PROMO           => '#e8723a',
        };
    }
}