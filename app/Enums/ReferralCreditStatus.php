<?php

namespace App\Enums;

enum ReferralCreditStatus: string
{
    case Available = 'available';
    case Consumed = 'consumed';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponible',
            self::Consumed => 'Consommé',
        };
    }
}
