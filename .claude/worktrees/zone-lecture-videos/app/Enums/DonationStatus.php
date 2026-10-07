<?php

namespace App\Enums;

enum DonationStatus: string
{
    case Pending = 'pending';
    case Successful = 'successful';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Successful => 'Réussi',
            self::Failed => 'Échoué',
        };
    }
}
