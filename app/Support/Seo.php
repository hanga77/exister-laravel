<?php

namespace App\Support;

final class Seo
{
    public static function description(?string $html, int $limit = 155): string
    {
        $text = trim(strip_tags((string) $html));

        return mb_substr($text, 0, $limit);
    }
}
