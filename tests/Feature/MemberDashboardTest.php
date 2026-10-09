<?php

namespace Tests\Feature;

use App\Enums\MembershipStatus;
use App\Enums\ReferralCreditStatus;
use App\Models\Donation;
use App\Models\Membership;
use App\Models\ReferralCredit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MemberDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_non_connecte_est_redirige_vers_la_connexion(): void
    {
        $this->get('/mon-compte')->assertRedirect('/connexion');
    }

    public function test_le_tableau_de_bord_affiche_l_absence_d_adhesion(): void
    {
        $membre = User::factory()->create();

        $this->actingAs($membre)->get('/mon-compte')
            ->assertOk()
            ->assertSee('pas encore d\'adhésion active');
    }

    public function test_le_tableau_de_bord_affiche_l_adhesion_active(): void
    {
        $membre = User::factory()->create();
        Membership::factory()->for($membre)->create([
            'status' => MembershipStatus::Active,
            'expires_at' => now()->addMonths(6),
        ]);

        $this->actingAs($membre)->get('/mon-compte')
            ->assertOk()
            ->assertSee('adhésion');
    }

    public function test_le_tableau_de_bord_affiche_une_adhesion_expiree_comme_expiree(): void
    {
        $membre = User::factory()->create();
        Membership::factory()->for($membre)->create([
            'status' => MembershipStatus::Active,
            'expires_at' => now()->subMonth(),
        ]);

        $this->actingAs($membre)->get('/mon-compte')
            ->assertOk()
            ->assertSee('a expiré le');
    }

    public function test_le_tableau_de_bord_affiche_le_code_de_parrainage_et_les_filleuls(): void
    {
        $membre = User::factory()->create();
        $filleul = User::factory()->create(['referred_by' => $membre->id, 'name' => 'Jean Dupont']);

        $this->actingAs($membre)->get('/mon-compte')
            ->assertOk()
            ->assertSee($membre->referral_code)
            ->assertSee('Jean Dupont');
    }

    public function test_le_tableau_de_bord_affiche_le_solde_de_credit_disponible(): void
    {
        $membre = User::factory()->create();
        ReferralCredit::factory()->create(['referrer_id' => $membre->id, 'amount' => 1000, 'status' => ReferralCreditStatus::Available]);
        ReferralCredit::factory()->create(['referrer_id' => $membre->id, 'amount' => 1000, 'status' => ReferralCreditStatus::Available]);
        ReferralCredit::factory()->create(['referrer_id' => $membre->id, 'amount' => 1000, 'status' => ReferralCreditStatus::Consumed]);

        $this->actingAs($membre)->get('/mon-compte')
            ->assertOk()
            ->assertSee('2 000 XAF');
    }

    public function test_le_tableau_de_bord_affiche_l_historique_de_dons_par_email(): void
    {
        $membre = User::factory()->create(['email' => 'marie@example.com']);
        Donation::factory()->create(['donor_email' => 'marie@example.com', 'amount' => 5000]);
        Donation::factory()->create(['donor_email' => 'quelqu-un-d-autre@example.com', 'amount' => 9999]);

        $response = $this->actingAs($membre)->get('/mon-compte');

        $response->assertOk()->assertSee('5 000');
        $response->assertDontSee('9 999');
    }

    public function test_un_compte_non_verifie_ne_voit_pas_les_dons_faits_avec_son_email(): void
    {
        $membre = User::factory()->unverified()->create(['email' => 'marie@example.com']);
        Donation::factory()->create(['donor_email' => 'marie@example.com', 'amount' => 5000]);

        $this->actingAs($membre)->get('/mon-compte')->assertOk()->assertDontSee('5 000');
    }

    public function test_un_membre_peut_modifier_son_profil(): void
    {
        $membre = User::factory()->create(['name' => 'Ancien Nom']);

        $response = $this->actingAs($membre)->patch('/mon-compte/profil', [
            'name' => 'Nouveau Nom',
            'email' => $membre->email,
            'phone' => '+237611111111',
        ]);

        $response->assertRedirect('/mon-compte');
        $this->assertSame('Nouveau Nom', $membre->fresh()->name);
        $this->assertSame('+237611111111', $membre->fresh()->phone);
    }

    public function test_changer_le_mot_de_passe_sans_le_mot_de_passe_actuel_est_refuse(): void
    {
        $membre = User::factory()->create(['password' => bcrypt('ancien-mot-de-passe')]);

        $response = $this->actingAs($membre)->patch('/mon-compte/profil', [
            'name' => $membre->name,
            'email' => $membre->email,
            'password' => 'nouveau-mot-de-passe',
            'password_confirmation' => 'nouveau-mot-de-passe',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('ancien-mot-de-passe', $membre->fresh()->password));
    }

    public function test_changer_le_mot_de_passe_avec_le_bon_mot_de_passe_actuel_fonctionne(): void
    {
        $membre = User::factory()->create(['password' => bcrypt('ancien-mot-de-passe')]);

        $this->actingAs($membre)->patch('/mon-compte/profil', [
            'name' => $membre->name,
            'email' => $membre->email,
            'password' => 'nouveau-mot-de-passe',
            'password_confirmation' => 'nouveau-mot-de-passe',
            'current_password' => 'ancien-mot-de-passe',
        ]);

        $this->assertTrue(Hash::check('nouveau-mot-de-passe', $membre->fresh()->password));
    }

    public function test_changer_l_email_sans_le_mot_de_passe_actuel_est_refuse(): void
    {
        $membre = User::factory()->create(['email' => 'ancien@example.com', 'password' => bcrypt('secret')]);

        $response = $this->actingAs($membre)->patch('/mon-compte/profil', [
            'name' => $membre->name,
            'email' => 'nouveau@example.com',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertSame('ancien@example.com', $membre->fresh()->email);
    }

    public function test_changer_l_email_n_envoie_aucun_lien_de_verification(): void
    {
        Notification::fake();

        $membre = User::factory()->create([
            'email' => 'ancien@example.com',
            'email_verified_at' => now(),
            'password' => bcrypt('secret'),
        ]);

        $response = $this->actingAs($membre)->patch('/mon-compte/profil', [
            'name' => $membre->name,
            'email' => 'nouveau@example.com',
            'current_password' => 'secret',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertSame('nouveau@example.com', $membre->fresh()->email);
        $this->assertNull($membre->fresh()->email_verified_at);
        Notification::assertNothingSent();
    }
}
