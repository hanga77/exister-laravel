<?php

namespace App\Enums;

enum DonationPledgeStatus: string
{
    case Active = 'active';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Actif',
            self::Cancelled => 'Annulé',
        };
    }
}
