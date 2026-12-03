<?php

namespace App\Enum;

enum StatutPaiement: string
{
    case EN_ATTENTE = 'en_attente';
    case REUSSI = 'reussi';
    case ECHOUE = 'echoue';
    case REMBOURSE = 'rembourse';

    public function label(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::REUSSI => 'Réussi',
            self::ECHOUE => 'Échoué',
            self::REMBOURSE => 'Remboursé',
        };
    }
}