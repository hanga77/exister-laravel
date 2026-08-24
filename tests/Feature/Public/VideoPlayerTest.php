<?php

namespace Tests\Feature\Public;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoPlayerTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): string
    {
        return __DIR__.'/../../fixtures/test-image.jpg';
    }

    public function test_la_fiche_projet_affiche_le_lecteur_pour_un_lien_youtube(): void
    {
        $projet = Project::factory()->create(['video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'is_published' => true]);

        $this->get(route('projects.show', $projet->slug))
            ->assertOk()
            ->assertSee('https://www.youtube.com/embed/dQw4w9WgXcQ', false);
    }

    public function test_la_fiche_projet_affiche_le_lecteur_pour_un_fichier_uploade(): void
    {
        $projet = Project::factory()->create(['is_published' => true]);
        $projet->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('video');

        $this->get(route('projects.show', $projet->slug))
            ->assertOk()
            ->assertSee($projet->getFirstMediaUrl('video'), false);
    }

    public function test_la_fiche_projet_n_affiche_aucun_lecteur_sans_video(): void
    {
        $projet = Project::factory()->create(['video_url' => null, 'is_published' => true]);

        $response = $this->get(route('projects.show', $projet->slug));

        $response->assertOk();
        $this->assertStringNotContainsString('<iframe', $response->getContent());
        $this->assertStringNotContainsString('<video', $response->getContent());
    }

    public function test_la_fiche_projet_n_affiche_pas_d_iframe_pour_un_lien_mal_forme(): void
    {
        $projet = Project::factory()->create(['video_url' => 'https://example.com/pas-une-video', 'is_published' => true]);

        $response = $this->get(route('projects.show', $projet->slug));

        $response->assertOk();
        $this->assertStringNotContainsString('<iframe', $response->getContent());
    }
}
