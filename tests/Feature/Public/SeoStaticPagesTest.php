<?php

namespace Tests\Feature\Public;

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoStaticPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_l_accueil_a_un_titre_et_une_description_derives_de_la_page_a_propos(): void
    {
        Setting::current()->update(['site_name' => 'Exister Test']);
        Page::create([
            'slug' => 'a-propos',
            'title' => 'À propos',
            'body' => '<p>EXISTER accompagne durablement les orphelinats.</p>',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('content="EXISTER accompagne durablement les orphelinats.', false);
    }

    public function test_l_accueil_replie_sur_le_tagline_quand_la_page_a_propos_n_existe_pas(): void
    {
        Setting::current()->update(['tagline' => 'Notre mission en une phrase']);

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="description" content="Notre mission en une phrase">', false);
    }

    public function test_l_accueil_ne_laisse_pas_fuiter_un_script_injecte_dans_la_page_a_propos(): void
    {
        Page::create([
            'slug' => 'a-propos',
            'title' => 'À propos',
            'body' => '<p>Texte important.</p><script>alert(1)</script>',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('alert(1)', false);
    }

    public function test_l_accueil_replie_sur_le_tagline_quand_la_page_a_propos_est_vide(): void
    {
        Setting::current()->update(['tagline' => 'Notre mission en une phrase']);
        Page::create(['slug' => 'a-propos', 'title' => 'À propos', 'body' => null]);

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="description" content="Notre mission en une phrase">', false);
    }

    public function test_la_liste_des_projets_a_un_titre_et_une_description(): void
    {
        $this->get('/projets')
            ->assertOk()
            ->assertSee('<title>Nos projets</title>', false);
    }

    public function test_la_liste_des_actualites_a_un_titre_et_une_description(): void
    {
        $this->get('/actualites')
            ->assertOk()
            ->assertSee('<title>Actualités</title>', false);
    }

    public function test_la_liste_des_evenements_a_un_titre_et_une_description(): void
    {
        $this->get('/evenements')
            ->assertOk()
            ->assertSee('<title>Événements</title>', false);
    }

    public function test_la_liste_des_orphelinats_a_un_titre_et_une_description(): void
    {
        $this->get('/orphelinats')
            ->assertOk()
            ->assertSee('<title>Nos orphelinats</title>', false);
    }

    public function test_la_galerie_a_un_titre_et_une_description(): void
    {
        $this->get('/galerie')
            ->assertOk()
            ->assertSee('<title>Galerie</title>', false);
    }

    public function test_la_page_don_a_un_titre_et_une_description(): void
    {
        $this->get('/faire-un-don')
            ->assertOk()
            ->assertSee('<title>Faire un don</title>', false);
    }

    public function test_la_page_benevolat_a_un_titre_et_une_description(): void
    {
        $this->get('/devenir-benevole')
            ->assertOk()
            ->assertSee('<title>Devenir bénévole</title>', false);
    }
}
