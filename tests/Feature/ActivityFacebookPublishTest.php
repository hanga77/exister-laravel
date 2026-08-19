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
}
