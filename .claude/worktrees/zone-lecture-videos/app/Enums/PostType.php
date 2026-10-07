<?php

namespace App\Enums;

enum PostType: string
{
    case News = 'news';
    case Announcement = 'announcement';

    public function label(): string
    {
        return match ($this) {
            self::News => 'Actualité',
            self::Announcement => 'Annonce',
        };
    }
}
