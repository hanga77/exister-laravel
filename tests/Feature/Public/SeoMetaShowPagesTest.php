<?php

namespace Tests\Feature\Public;

use App\Models\Center;
use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoMetaShowPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_fiche_projet_a_un_titre_et_une_description_derives_du_contenu(): void
    {
        $projet = Project::factory()->create([
            'title' => 'Réhabilitation du centre de Bastos',
            'description' => 'Un projet unique de réhabilitation pour les enfants.',
            'is_published' => true,
        ]);
        $projet->centers()->attach(Center::factory()->create());

        $this->get('/projets/'.$projet->slug)
            ->assertOk()
            ->assertSee('<title>Réhabilitation du centre de Bastos</title>', false)
            ->assertSee('content="Un projet unique de réhabilitation pour les enfants.', false);
    }

    public function test_la_fiche_article_a_un_titre_et_une_description_derives_de_l_extrait(): void
    {
        $article = Post::factory()->create([
            'title' => 'Distribution de vivres',
            'excerpt' => 'Retour sur la distribution de vivres du mois.',
        ]);

        $this->get('/actualites/'.$article->slug)
            ->assertOk()
            ->assertSee('<title>Distribution de vivres</title>', false)
            ->assertSee('content="Retour sur la distribution de vivres du mois.', false);
    }

    public function test_la_fiche_article_replie_sur_le_tagline_quand_l_extrait_et_le_corps_sont_vides(): void
    {
        Setting::current()->update(['tagline' => 'Notre mission en une phrase']);
        $article = Post::factory()->create(['excerpt' => '', 'body' => '']);

        $this->get('/actualites/'.$article->slug)
            ->assertOk()
            ->assertSee('<meta name="description" content="Notre mission en une phrase">', false);
    }

    public function test_la_fiche_evenement_a_un_titre_et_une_description_derives_du_contenu(): void
    {
        $evenement = Event::factory()->create([
            'title' => 'Journée portes ouvertes',
            'description' => 'Venez découvrir nos actions sur le terrain.',
        ]);

        $this->get('/evenements/'.$evenement->slug)
            ->assertOk()
            ->assertSee('<title>Journée portes ouvertes</title>', false)
            ->assertSee('content="Venez découvrir nos actions sur le terrain.', false);
    }

    public function test_la_fiche_orphelinat_a_un_titre_et_une_description_derives_du_contenu(): void
    {
        $centre = Center::factory()->create([
            'name' => 'Foyer Espoir',
            'description' => 'Un foyer qui accueille des orphelins depuis 2010.',
        ]);

        $this->get('/orphelinats/'.$centre->slug)
            ->assertOk()
            ->assertSee('<title>Foyer Espoir</title>', false)
            ->assertSee('content="Un foyer qui accueille des orphelins depuis 2010.', false);
    }

    public function test_la_page_a_propos_a_un_titre_et_une_description_derives_du_contenu(): void
    {
        Page::create([
            'slug' => 'a-propos',
            'title' => 'À propos',
            'body' => '<p>EXISTER accompagne durablement les orphelinats du Cameroun.</p>',
        ]);

        $this->get('/a-propos')
            ->assertOk()
            ->assertSee('<title>À propos</title>', false)
            ->assertSee('content="EXISTER accompagne durablement les orphelinats du Cameroun.', false);
    }
}
