<?php

namespace Tests\Feature;

use App\Enums\DonationPledgeStatus;
use App\Enums\VolunteerStatus;
use App\Models\Donation;
use App\Models\DonationPledge;
use App\Models\Membership;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Models\Volunteer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberAccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_non_connecte_est_redirige_vers_la_connexion(): void
    {
        $this->delete('/mon-compte', ['password' => 'password'])->assertRedirect('/connexion');
    }

    public function test_la_suppression_est_refusee_avec_un_mauvais_mot_de_passe(): void
    {
        $membre = User::factory()->create(['password' => bcrypt('secret')]);

        $response = $this->actingAs($membre)->delete('/mon-compte', ['password' => 'mauvais-mot-de-passe']);

        $response->assertSessionHasErrors('password');
        $this->assertNotNull(User::find($membre->id));
    }

    public function test_la_suppression_efface_le_compte_et_anonymise_les_dons_et_la_candidature_benevole(): void
    {
        $membre = User::factory()->create(['email' => 'marie@example.com', 'password' => bcrypt('secret')]);
        $don = Donation::factory()->create([
            'donor_email' => 'marie@example.com',
            'donor_name' => 'Marie Curie',
            'reference' => 'EXI-00000001',
        ]);
        $benevolat = Volunteer::factory()->create([
            'user_id' => $membre->id,
            'full_name' => 'Marie Curie',
            'status' => VolunteerStatus::Approved,
        ]);
        $abonnement = NewsletterSubscriber::factory()->create(['email' => 'marie@example.com']);

        $response = $this->actingAs($membre)->delete('/mon-compte', ['password' => 'secret']);

        $response->assertRedirect(route('home'));
        $this->assertNull(User::find($membre->id));

        $don->refresh();
        $this->assertSame('Donateur anonymisé', $don->donor_name);
        $this->assertNull($don->donor_email);
        $this->assertNull($don->donor_phone);
        $this->assertSame('EXI-00000001', $don->reference);

        $benevolat->refresh();
        $this->assertSame('Bénévole anonymisé', $benevolat->full_name);
        $this->assertNotSame('marie@example.com', $benevolat->email);
        $this->assertNull($benevolat->motivation);

        $abonnement->refresh();
        $this->assertSame('marie@example.com', $abonnement->email);
    }

    public function test_la_suppression_d_un_compte_non_verifie_ne_touche_pas_aux_dons_de_cet_email(): void
    {
        $membre = User::factory()->unverified()->create(['email' => 'marie@example.com', 'password' => bcrypt('secret')]);
        $don = Donation::factory()->create(['donor_email' => 'marie@example.com', 'donor_name' => 'Marie Curie']);
        $engagement = DonationPledge::factory()->create(['donor_email' => 'marie@example.com']);

        $this->actingAs($membre)->delete('/mon-compte', ['password' => 'secret']);

        $this->assertNull(User::find($membre->id));
        $this->assertSame('marie@example.com', $don->fresh()->donor_email);
        $this->assertSame('Marie Curie', $don->fresh()->donor_name);
        $this->assertSame('marie@example.com', $engagement->fresh()->donor_email);
    }

    public function test_la_suppression_efface_l_adhesion_liee_par_cascade(): void
    {
        $membre = User::factory()->create(['password' => bcrypt('secret')]);
        $adhesion = Membership::factory()->for($membre)->create();

        $this->actingAs($membre)->delete('/mon-compte', ['password' => 'secret']);

        $this->assertNull(Membership::find($adhesion->id));
    }

    public function test_la_suppression_anonymise_et_annule_les_engagements_de_dons_lies(): void
    {
        $membre = User::factory()->create(['email' => 'marie@example.com', 'password' => bcrypt('secret')]);
        $engagement = DonationPledge::factory()->create([
            'donor_email' => 'marie@example.com',
            'donor_name' => 'Marie Curie',
            'status' => DonationPledgeStatus::Active,
        ]);

        $this->actingAs($membre)->delete('/mon-compte', ['password' => 'secret']);

        $engagement->refresh();
        $this->assertSame(DonationPledgeStatus::Cancelled, $engagement->status);
        $this->assertSame('Donateur anonymisé', $engagement->donor_name);
        $this->assertNull($engagement->donor_email);
        $this->assertNull($engagement->donor_phone);
    }
}
