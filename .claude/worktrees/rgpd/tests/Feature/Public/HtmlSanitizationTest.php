<?php

namespace Tests\Feature\Public;

use App\Mail\NewsletterCampaignMail;
use App\Models\Center;
use App\Models\Event;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\ProjectUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HtmlSanitizationTest extends TestCase
{
    use RefreshDatabase;

    private const PAYLOAD_SCRIPT = '<script>alert(1)</script>';

    private const PAYLOAD_ONERROR = '<img src="x" onerror="alert(1)">';

    private const CONTENU_LEGITIME = '<p>Texte <strong>important</strong> avec un <a href="https://exister-org.com">lien</a>.</p>';

    public function test_la_fiche_article_neutralise_un_script_injecte_dans_le_contenu(): void
    {
        $article = Post::factory()->create([
            'body' => self::CONTENU_LEGITIME.self::PAYLOAD_SCRIPT,
        ]);

        $response = $this->get('/actualites/'.$article->slug);

        $response->assertOk();
        $response->assertDontSee('alert(1)', false);
        $response->assertSee('important', false);
        $response->assertSee('href="https://exister-org.com"', false);
    }

    public function test_la_fiche_projet_neutralise_un_gestionnaire_d_evenement_injecte_dans_la_description(): void
    {
        $projet = Project::factory()->create([
            'description' => self::CONTENU_LEGITIME.self::PAYLOAD_ONERROR,
        ]);

        $response = $this->get('/projets/'.$projet->slug);

        $response->assertOk();
        $response->assertDontSee('onerror', false);
        $response->assertSee('important', false);
    }

    public function test_une_mise_a_jour_de_projet_neutralise_un_script_injecte(): void
    {
        $projet = Project::factory()->create();
        $projet->centers()->attach(Center::factory()->create());
        ProjectUpdate::factory()->create([
            'project_id' => $projet->id,
            'body' => self::CONTENU_LEGITIME.self::PAYLOAD_SCRIPT,
            'published_at' => now()->subDay(),
        ]);

        $response = $this->get('/projets/'.$projet->slug);

        $response->assertOk();
        $response->assertDontSee('alert(1)', false);
        $response->assertSee('important', false);
    }

    public function test_la_fiche_orphelinat_neutralise_un_script_injecte_dans_la_description(): void
    {
        $centre = Center::factory()->create([
            'description' => self::CONTENU_LEGITIME.self::PAYLOAD_SCRIPT,
        ]);

        $response = $this->get('/orphelinats/'.$centre->slug);

        $response->assertOk();
        $response->assertDontSee('alert(1)', false);
        $response->assertSee('important', false);
    }

    public function test_la_fiche_evenement_neutralise_un_gestionnaire_d_evenement_injecte(): void
    {
        $evenement = Event::factory()->create([
            'description' => self::CONTENU_LEGITIME.self::PAYLOAD_ONERROR,
        ]);

        $response = $this->get('/evenements/'.$evenement->slug);

        $response->assertOk();
        $response->assertDontSee('onerror', false);
        $response->assertSee('important', false);
    }

    public function test_la_page_a_propos_neutralise_un_script_injecte(): void
    {
        Page::create([
            'slug' => 'a-propos',
            'title' => 'À propos',
            'body' => self::CONTENU_LEGITIME.self::PAYLOAD_SCRIPT,
        ]);

        $response = $this->get('/a-propos');

        $response->assertOk();
        $response->assertDontSee('alert(1)', false);
        $response->assertSee('important', false);
    }

    public function test_le_mail_de_campagne_newsletter_neutralise_un_script_injecte(): void
    {
        $campagne = NewsletterCampaign::factory()->create([
            'body' => self::CONTENU_LEGITIME.self::PAYLOAD_SCRIPT,
        ]);
        $abonne = NewsletterSubscriber::factory()->create();

        $rendu = (new NewsletterCampaignMail($campagne, $abonne))->render();

        $this->assertStringNotContainsString('<script>', $rendu);
        $this->assertStringContainsString('important', $rendu);
    }
}
