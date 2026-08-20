<?php

namespace Tests\Feature;

use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ActivityFacebookPublishTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_publier_avec_succes_renseigne_facebook_post_id_et_facebook_published_at(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['id' => 'FB-POST-123'], 200),
        ]);

        $activite = Activity::factory()->create();

        Livewire::test(ListActivities::class)
            ->callTableAction('publishToFacebook', $activite);

        $activite->refresh();
        $this->assertSame('FB-POST-123', $activite->facebook_post_id);
        $this->assertNotNull($activite->facebook_published_at);
    }

    public function test_l_action_n_est_plus_visible_apres_publication(): void
    {
        $activite = Activity::factory()->create(['facebook_published_at' => now()]);

        Livewire::test(ListActivities::class)
            ->assertTableActionHidden('publishToFacebook', $activite);
    }

    public function test_un_echec_de_publication_ne_modifie_rien_et_laisse_le_bouton_visible(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => ['message' => 'Invalid token']], 401),
        ]);

        $activite = Activity::factory()->create();

        Livewire::test(ListActivities::class)
            ->callTableAction('publishToFacebook', $activite);

        $activite->refresh();
        $this->assertNull($activite->facebook_post_id);
        $this->assertNull($activite->facebook_published_at);

        Livewire::test(ListActivities::class)
            ->assertTableActionVisible('publishToFacebook', $activite);
    }

    public function test_un_echec_de_connexion_ne_modifie_rien_et_laisse_le_bouton_visible(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $activite = Activity::factory()->create();

        Livewire::test(ListActivities::class)
            ->callTableAction('publishToFacebook', $activite);

        $activite->refresh();
        $this->assertNull($activite->facebook_post_id);
        $this->assertNull($activite->facebook_published_at);
    }

    public function test_une_activite_deja_publiee_ne_declenche_pas_un_second_appel_facebook(): void
    {
        Http::fake();

        $activite = Activity::factory()->create([
            'facebook_post_id' => 'FB-POST-EXISTANT',
            'facebook_published_at' => now(),
        ]);

        // visible() n'est qu'un filtre de rendu côté client : Filament ne revérifie
        // pas isVisible() côté serveur avant d'exécuter l'action (seul isDisabled()
        // l'est). On simule directement un second onglet admin / replay de requête en
        // montant puis en appelant l'action, en contournant l'assertion de visibilité
        // que callTableAction() effectue par commodité de test.
        Livewire::test(ListActivities::class)
            ->mountTableAction('publishToFacebook', $activite)
            ->callMountedTableAction();

        Http::assertNothingSent();

        $activite->refresh();
        $this->assertSame('FB-POST-EXISTANT', $activite->facebook_post_id);
    }

    public function test_un_editeur_ne_voit_pas_l_action_publier_sur_facebook(): void
    {
        $this->actingAs(User::factory()->editor()->create());
        $activite = Activity::factory()->create();

        Livewire::test(ListActivities::class)
            ->assertTableActionHidden('publishToFacebook', $activite);
    }

    public function test_un_admin_voit_l_action_publier_sur_facebook(): void
    {
        $activite = Activity::factory()->create();

        Livewire::test(ListActivities::class)
            ->assertTableActionVisible('publishToFacebook', $activite);
    }

    public function test_un_editeur_ne_peut_pas_publier_en_contournant_l_interface(): void
    {
        Http::fake();
        $this->actingAs(User::factory()->editor()->create());
        $activite = Activity::factory()->create();

        // visible() n'est qu'un filtre de rendu côté client : sans vérification du rôle
        // à l'intérieur du closure de l'action, un Editor pourrait invoquer l'action côté
        // serveur en contournant l'UI (même technique que le test de non-republication
        // ci-dessus, appliquée ici à la dimension rôle plutôt qu'au statut de publication).
        Livewire::test(ListActivities::class)
            ->mountTableAction('publishToFacebook', $activite)
            ->callMountedTableAction();

        Http::assertNothingSent();

        $activite->refresh();
        $this->assertNull($activite->facebook_post_id);
        $this->assertNull($activite->facebook_published_at);
    }
}
