<?php

namespace Tests\Feature\Public;

use App\Models\Center;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GalleryVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_galerie_affiche_le_badge_video_pour_le_centre_actif(): void
    {
        $centre = Center::factory()->create(['name' => 'Foyer Espérance', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ']);

        $this->get('/galerie?filtre='.$centre->slug)
            ->assertOk()
            ->assertSee('▶', false)
            ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false);
    }

    public function test_la_galerie_n_affiche_pas_de_badge_sans_video(): void
    {
        $centre = Center::factory()->create(['name' => 'Foyer Espérance', 'video_url' => null]);

        $response = $this->get('/galerie?filtre='.$centre->slug);

        $response->assertOk();
        $this->assertStringNotContainsString('<iframe', $response->getContent());
    }

    public function test_la_galerie_n_affiche_pas_de_badge_pour_un_lien_video_mal_forme_sans_fichier(): void
    {
        $centre = Center::factory()->create(['name' => 'Foyer Espérance', 'video_url' => 'https://example.com/pas-une-video']);

        $response = $this->get('/galerie?filtre='.$centre->slug);

        $response->assertOk();
        $response->assertDontSee('▶', false);
    }
}
