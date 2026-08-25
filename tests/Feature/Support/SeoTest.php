<?php

namespace Tests\Feature\Support;

use App\Support\Seo;
use Tests\TestCase;

class SeoTest extends TestCase
{
    public function test_description_retire_le_html_et_tronque_a_155_caracteres(): void
    {
        $html = '<p>'.str_repeat('a', 200).'</p>';

        $resultat = Seo::description($html);

        $this->assertStringNotContainsString('<p>', $resultat);
        $this->assertLessThanOrEqual(155, mb_strlen($resultat));
    }

    public function test_description_ne_tronque_pas_un_texte_court(): void
    {
        $resultat = Seo::description('<p>Texte court.</p>');

        $this->assertSame('Texte court.', $resultat);
    }

    public function test_description_retourne_une_chaine_vide_pour_null(): void
    {
        $this->assertSame('', Seo::description(null));
    }

    public function test_description_retourne_une_chaine_vide_pour_une_chaine_vide(): void
    {
        $this->assertSame('', Seo::description(''));
    }

    public function test_description_accepte_une_limite_personnalisee(): void
    {
        $resultat = Seo::description('<p>'.str_repeat('a', 50).'</p>', 10);

        $this->assertLessThanOrEqual(10, mb_strlen($resultat));
    }

    public function test_description_ne_laisse_pas_fuiter_le_contenu_d_un_script_injecte(): void
    {
        $resultat = Seo::description('<p>Texte important.</p><script>alert(1)</script>');

        $this->assertStringNotContainsString('alert(1)', $resultat);
        $this->assertStringContainsString('Texte important.', $resultat);
    }
}
