<?php

namespace Tests\Feature\Public;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\Center;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CenterVideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_fiche_centre_affiche_le_lecteur_pour_la_video_du_centre(): void
    {
        $centre = Center::factory()->create(['video_url' => 'https://youtu.be/dQw4w9WgXcQ']);

        $this->get(route('centers.show', $centre->slug))
            ->assertOk()
            ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false);
    }

    public function test_une_activite_avec_video_affiche_un_lien_voir_la_video(): void
    {
        $centre = Center::factory()->create();
        Activity::factory()->for($centre)->create([
            'title' => 'Distribution avec vidéo',
            'status' => ActivityStatus::Completed,
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        ]);

        $response = $this->get(route('centers.show', $centre->slug));

        $response->assertOk()
            ->assertSee('Distribution avec vidéo')
            ->assertSee('Voir la vidéo')
            ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false);
    }

    public function test_une_activite_sans_video_n_affiche_pas_de_lien(): void
    {
        $centre = Center::factory()->create();
        Activity::factory()->for($centre)->create([
            'title' => 'Distribution sans vidéo',
            'status' => ActivityStatus::Completed,
            'video_url' => null,
        ]);

        $this->get(route('centers.show', $centre->slug))
            ->assertOk()
            ->assertSee('Distribution sans vidéo')
            ->assertDontSee('Voir la vidéo');
    }

    public function test_une_activite_avec_lien_video_mal_forme_et_sans_fichier_n_affiche_pas_de_lien(): void
    {
        $centre = Center::factory()->create();
        Activity::factory()->for($centre)->create([
            'title' => 'Distribution avec lien invalide',
            'status' => ActivityStatus::Completed,
            'video_url' => 'https://example.com/pas-une-video',
        ]);

        $this->get(route('centers.show', $centre->slug))
            ->assertOk()
            ->assertSee('Distribution avec lien invalide')
            ->assertDontSee('Voir la vidéo');
    }
}
