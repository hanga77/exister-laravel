<?php

namespace Tests\Feature\Public;

use App\Models\Center;
use App\Models\Event;
use App\Models\Post;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_sitemap_repond_en_xml_et_contient_les_pages_statiques(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('<urlset', false);
        $response->assertSee('<loc>'.url('/').'</loc>', false);
        $response->assertSee('<loc>'.route('projects.index').'</loc>', false);
        $response->assertSee('<loc>'.route('about').'</loc>', false);
        $response->assertSee('<loc>'.route('privacy').'</loc>', false);
    }

    public function test_le_sitemap_liste_un_projet_publie(): void
    {
        $projet = Project::factory()->create(['is_published' => true]);
        $projet->centers()->attach(Center::factory()->create());

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.route('projects.show', $projet).'</loc>', false);
    }

    public function test_le_sitemap_n_inclut_pas_un_projet_non_publie(): void
    {
        $projet = Project::factory()->create(['is_published' => false]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee($projet->slug, false);
    }

    public function test_le_sitemap_liste_un_article_publie(): void
    {
        $article = Post::factory()->create(['published_at' => now()->subDay()]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>'.route('posts.show', $article).'</loc>', false);
    }

    public function test_le_sitemap_n_inclut_pas_un_article_non_publie(): void
    {
        $article = Post::factory()->create(['published_at' => null]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee($article->slug, false);
    }

    public function test_le_sitemap_liste_un_evenement_et_un_orphelinat(): void
    {
        $evenement = Event::factory()->create();
        $centre = Center::factory()->create();

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertSee('<loc>'.route('events.show', $evenement).'</loc>', false);
        $response->assertSee('<loc>'.route('centers.show', $centre).'</loc>', false);
    }
}
