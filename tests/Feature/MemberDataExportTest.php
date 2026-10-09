<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberDataExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_non_connecte_est_redirige_vers_la_connexion(): void
    {
        $this->get('/mon-compte/export')->assertRedirect('/connexion');
    }

    public function test_l_export_contient_le_profil_les_dons_et_les_adhesions(): void
    {
        $membre = User::factory()->create([
            'name' => 'Marie Curie',
            'email' => 'marie@example.com',
            'phone' => '+237600000000',
        ]);
        Donation::factory()->create(['donor_email' => 'marie@example.com', 'reference' => 'EXI-00000001', 'amount' => 5000]);
        Donation::factory()->create(['donor_email' => 'quelqu-un-d-autre@example.com', 'reference' => 'EXI-00000002']);
        Membership::factory()->for($membre)->create(['amount' => 10000]);

        $response = $this->actingAs($membre)->get('/mon-compte/export');

        $response->assertOk();
        $response->assertDownload('mes-donnees-exister.json');

        $donnees = json_decode($response->streamedContent(), true);

        $this->assertSame('Marie Curie', $donnees['profil']['name']);
        $this->assertSame('marie@example.com', $donnees['profil']['email']);
        $this->assertCount(1, $donnees['dons']);
        $this->assertSame('EXI-00000001', $donnees['dons'][0]['reference']);
        $this->assertCount(1, $donnees['adhesions']);
    }

    public function test_l_export_d_un_compte_non_verifie_n_inclut_pas_les_dons(): void
    {
        $membre = User::factory()->unverified()->create(['email' => 'marie@example.com']);
        Donation::factory()->create(['donor_email' => 'marie@example.com']);

        $donnees = json_decode($this->actingAs($membre)->get('/mon-compte/export')->streamedContent(), true);

        $this->assertSame([], $donnees['dons']);
    }

    public function test_l_export_n_inclut_pas_le_mot_de_passe(): void
    {
        $membre = User::factory()->create();

        $response = $this->actingAs($membre)->get('/mon-compte/export');

        $contenu = $response->streamedContent();
        $this->assertStringNotContainsString($membre->password, $contenu);
    }
}
