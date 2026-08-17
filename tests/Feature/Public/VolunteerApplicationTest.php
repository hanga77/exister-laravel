<?php

namespace Tests\Feature\Public;

use App\Models\Volunteer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VolunteerApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_formulaire_de_candidature_s_affiche(): void
    {
        $this->get('/devenir-benevole')->assertOk();
    }

    public function test_une_candidature_valide_est_enregistree(): void
    {
        $response = $this->post('/devenir-benevole', [
            'full_name' => 'Awa Ndiaye',
            'email' => 'awa@example.com',
            'phone' => '699000000',
            'country' => 'Cameroun',
            'city' => 'Douala',
            'motivation' => 'Je veux aider les orphelinats.',
        ]);

        $response->assertRedirect(route('volunteer'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('volunteers', [
            'full_name' => 'Awa Ndiaye',
            'email' => 'awa@example.com',
            'status' => 'pending',
        ]);
    }

    public function test_la_candidature_echoue_sans_nom_ni_email(): void
    {
        $response = $this->post('/devenir-benevole', [
            'phone' => '699000000',
        ]);

        $response->assertSessionHasErrors(['full_name', 'email']);
        $this->assertDatabaseCount('volunteers', 0);
    }

    public function test_la_candidature_echoue_avec_un_email_invalide(): void
    {
        $response = $this->post('/devenir-benevole', [
            'full_name' => 'Awa Ndiaye',
            'email' => 'pas-un-email',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_plusieurs_candidatures_du_meme_email_sont_toutes_enregistrees(): void
    {
        Volunteer::factory()->create(['email' => 'awa@example.com']);

        $this->post('/devenir-benevole', [
            'full_name' => 'Awa Ndiaye',
            'email' => 'awa@example.com',
        ])->assertRedirect(route('volunteer'));

        $this->assertDatabaseCount('volunteers', 2);
    }
}
