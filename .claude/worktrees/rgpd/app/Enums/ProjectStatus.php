<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Upcoming = 'upcoming';
    case Ongoing = 'ongoing';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Upcoming => 'À venir',
            self::Ongoing => 'En cours',
            self::Completed => 'Terminé',
        };
    }
}
