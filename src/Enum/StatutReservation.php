<?php

namespace App\Enum;

enum StatutReservation: string
{
    case EN_ATTENTE = 'en_attente';
    case CONFIRMEE = 'confirmee';
    case REFUSEE = 'refusee';
    case ANNULEE = 'annulee';
    case TERMINEE = 'terminee';

    public function label(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::CONFIRMEE => 'Confirmée',
            self::REFUSEE => 'Refusée',
            self::ANNULEE => 'Annulée',
            self::TERMINEE => 'Terminée',
        };
    }

    // Couleur du badge Bootstrap
    public function badge(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'warning',
            self::CONFIRMEE => 'success',
            self::REFUSEE => 'danger',
            self::ANNULEE => 'secondary',
            self::TERMINEE => 'info',
        };
    }
}