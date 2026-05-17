<?php

namespace App\Enum;

enum ModePaiement: string
{
    case CARTE_BANCAIRE = 'CARTE_BANCAIRE';
    case PAYPAL         = 'PAYPAL'; 
    case A_LA_LIVRAISON = 'A_LA_LIVRAISON';

    public function label(): string
    {
        return match($this) {
            self::CARTE_BANCAIRE => 'Carte bancaire',
            self::PAYPAL         => 'Paiement en ligne (PayPal)',
            self::A_LA_LIVRAISON => 'Paiement à la livraison',
        };
    }
}