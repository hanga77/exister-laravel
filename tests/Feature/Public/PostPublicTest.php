<?php

namespace Tests\Feature\Public;

use App\Enums\PostType;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PostPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_liste_des_actualites_affiche_les_epingles_en_premier(): void
    {
        Post::factory()->create(['title' => 'Article normal', 'published_at' => now()->subDays(2), 'is_pinned' => false]);
        Post::factory()->create(['title' => 'Annonce épinglée', 'published_at' => now()->subDays(5), 'is_pinned' => true]);

        $response = $this->get('/actualites');

        $response->assertOk();
        $content = $response->getContent();
        $this->assertLessThan(
            strpos($content, 'Article normal'),
            strpos($content, 'Annonce épinglée')
        );
    }

    public function test_la_liste_n_affiche_pas_les_articles_non_publies(): void
    {
        Post::factory()->create(['title' => 'Brouillon', 'published_at' => null]);

        $this->get('/actualites')->assertDontSee('Brouillon');
    }

    public function test_la_fiche_article_affiche_le_contenu(): void
    {
        $article = Post::factory()->create([
            'title' => 'Distribution de vivres',
            'body' => '<p>Contenu détaillé de la distribution.</p>',
            'type' => PostType::News,
        ]);

        $this->get('/actualites/'.$article->slug)
            ->assertOk()
            ->assertSee('Distribution de vivres')
            ->assertSee('Contenu détaillé de la distribution.', false);
    }

    public function test_un_brouillon_renvoie_404(): void
    {
        $brouillon = Post::factory()->create(['published_at' => null]);

        $this->get('/actualites/'.$brouillon->slug)->assertNotFound();
    }

    public function test_un_article_programme_dans_le_futur_renvoie_404(): void
    {
        $programme = Post::factory()->create(['published_at' => now()->addWeek()]);

        $this->get('/actualites/'.$programme->slug)->assertNotFound();
    }

    public function test_un_article_publie_exactement_maintenant_est_visible(): void
    {
        $maintenant = Carbon::create(2026, 1, 1, 12, 0, 0);
        Carbon::setTestNow($maintenant);

        $article = Post::factory()->create(['published_at' => $maintenant]);

        try {
            $this->get('/actualites/'.$article->slug)->assertOk();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_la_fiche_article_a_un_lien_de_retour_vers_la_liste(): void
    {
        $article = Post::factory()->create();

        $this->get('/actualites/'.$article->slug)
            ->assertOk()
            ->assertSee(route('posts.index'), false);
    }
}
