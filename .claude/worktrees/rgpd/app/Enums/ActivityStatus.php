<?php

namespace App\Enums;

enum ActivityStatus: string
{
    case Planned = 'planned';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'À mener',
            self::Completed => 'Menée',
        };
    }
}
