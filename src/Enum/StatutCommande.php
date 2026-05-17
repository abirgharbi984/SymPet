<?php

namespace App\Enum;

enum StatutCommande: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case EN_COURS   = 'EN_COURS';
    case EXPEDIEE   = 'EXPEDIEE';
    case LIVREE     = 'LIVREE';
    case ANNULEE    = 'ANNULEE';

    public function label(): string
    {
        return match($this) {
            self::EN_ATTENTE => 'En attente',
            self::EN_COURS   => 'En cours',
            self::EXPEDIEE   => 'Expédiée',
            self::LIVREE     => 'Livrée',
            self::ANNULEE    => 'Annulée',
        };
    }

    public function badgeClass(): string
    {
        return match($this) {
            self::EN_ATTENTE => 'warning',
            self::EN_COURS   => 'info',
            self::EXPEDIEE   => 'primary',
            self::LIVREE     => 'success',
            self::ANNULEE    => 'danger',
        };
    }
}