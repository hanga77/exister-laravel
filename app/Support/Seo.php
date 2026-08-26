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
        //
        // Les balises sont remplacees par un espace (pas juste retirees) pour
        // eviter que deux paragraphes collent ("<p>A</p><p>B</p>" -> "A B" et
        // non "AB"), et les entites HTML restantes (&amp;, &nbsp;...) sont
        // decodees pour eviter un double-echappement quand Blade affiche
        // ensuite la valeur avec {{ }}.
        $purified = Purify::clean((string) $html);
        $withoutTags = preg_replace('/<[^>]*>/', ' ', $purified);
        $decoded = html_entity_decode((string) $withoutTags, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $decoded));

        return mb_substr($text, 0, $limit);
    }
}
