<?php

namespace App\Support;

use Stevebauman\Purify\Facades\Purify;

final class Seo
{
    public static function description(?string $html, int $limit = 155): string
    {
        // Purify::clean() retire entierement les balises dangereuses (script,
        // style) ET leur contenu texte, contrairement a strip_tags() seul qui
        // ne retire que les balises et laisse le texte interne (donc "alert(1)"
        // d'un <script>alert(1)</script> injecte survivrait dans une meta
        // description en texte brut).
        $purified = Purify::clean((string) $html);
        $text = trim(strip_tags($purified));

        return mb_substr($text, 0, $limit);
    }
}
