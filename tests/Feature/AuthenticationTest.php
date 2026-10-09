<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_peut_s_inscrire_sans_code_de_parrainage(): void
    {
        Notification::fake();

        $response = $this->post('/inscription', [
            'name' => 'Marie Curie',
            'email' => 'marie@example.com',
            'password' => 'mot-de-passe-solide',
            'password_confirmation' => 'mot-de-passe-solide',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'marie@example.com', 'referred_by' => null]);
        Notification::assertNothingSent();
    }

    public function test_un_visiteur_peut_s_inscrire_avec_un_code_de_parrainage_valide(): void
    {
        Notification::fake();
        $parrain = User::factory()->create();

        $this->post('/inscription', [
            'name' => 'Marie Curie',
            'email' => 'marie@example.com',
            'password' => 'mot-de-passe-solide',
            'password_confirmation' => 'mot-de-passe-solide',
            'referral_code' => $parrain->referral_code,
        ]);

        $this->assertDatabaseHas('users', ['email' => 'marie@example.com', 'referred_by' => $parrain->id]);
    }

    public function test_un_code_de_parrainage_invalide_n_empeche_pas_l_inscription(): void
    {
        Notification::fake();

        $response = $this->post('/inscription', [
            'name' => 'Marie Curie',
            'email' => 'marie@example.com',
            'password' => 'mot-de-passe-solide',
            'password_confirmation' => 'mot-de-passe-solide',
            'referral_code' => 'INEXISTANT',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'marie@example.com', 'referred_by' => null]);
    }

    public function test_un_membre_non_verifie_accede_a_mon_compte(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/mon-compte')->assertOk();
    }

    public function test_un_membre_verifie_peut_se_connecter(): void
    {
        $user = User::factory()->create(['password' => bcrypt('mot-de-passe-solide')]);

        $response = $this->post('/connexion', [
            'email' => $user->email,
            'password' => 'mot-de-passe-solide',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/mon-compte');
    }

    public function test_un_admin_qui_se_connecte_par_le_site_arrive_sur_le_panel(): void
    {
        $admin = User::factory()->admin()->create(['password' => bcrypt('mot-de-passe-solide')]);

        $this->post('/connexion', ['email' => $admin->email, 'password' => 'mot-de-passe-solide'])
            ->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk();
    }

    public function test_un_editeur_qui_se_connecte_par_le_site_arrive_sur_le_panel(): void
    {
        $editeur = User::factory()->editor()->create(['password' => bcrypt('mot-de-passe-solide')]);

        $this->post('/connexion', ['email' => $editeur->email, 'password' => 'mot-de-passe-solide'])
            ->assertRedirect('/admin');
    }

    public function test_le_menu_affiche_le_lien_administration_aux_seuls_admins(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/')->assertSee('Administration');
        $this->actingAs(User::factory()->create())->get('/')->assertDontSee('Administration');
    }

    public function test_le_menu_propose_la_deconnexion_aux_membres_connectes(): void
    {
        $this->actingAs(User::factory()->create())->get('/')
            ->assertSee('Déconnexion')
            ->assertSee('action="'.route('logout').'"', false);
    }

    public function test_un_visiteur_ne_voit_pas_la_deconnexion(): void
    {
        $this->get('/')->assertDontSee('Déconnexion');
    }

    public function test_un_membre_peut_se_deconnecter(): void
    {
        $this->actingAs(User::factory()->create())->post(route('logout'))->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_un_mauvais_mot_de_passe_affiche_un_message_en_francais(): void
    {
        $user = User::factory()->create(['password' => bcrypt('mot-de-passe-solide')]);

        $this->post('/connexion', ['email' => $user->email, 'password' => 'mauvais'])
            ->assertSessionHasErrors(['email' => 'Ces identifiants ne correspondent à aucun compte.']);
    }

    public function test_un_champ_manquant_affiche_un_message_en_francais(): void
    {
        $this->post('/connexion', ['email' => '', 'password' => ''])
            ->assertSessionHasErrors(['email' => 'Le champ email est obligatoire.']);
    }

    /** @dataProvider pagesDeConnexion */
    public function test_les_pages_de_connexion_ont_un_lien_retour_au_site(string $url): void
    {
        $this->get($url)->assertOk()->assertSee('Retour au site')->assertSee('href="'.route('home').'"', false);
    }

    public static function pagesDeConnexion(): array
    {
        return [['/connexion'], ['/inscription'], ['/mot-de-passe-oublie'], ['/admin/login']];
    }

    public function test_la_route_confirm_password_n_existe_plus(): void
    {
        $this->assertFalse(Route::has('password.confirm'));

        $user = User::factory()->create();
        $this->actingAs($user)->get('/confirm-password')->assertNotFound();
    }

    public function test_l_inscription_est_limitee_en_debit(): void
    {
        // Mot de passe de confirmation volontairement erroné : chaque tentative échoue la
        // validation (422) sans jamais créer ni connecter d'utilisateur, ce qui permettrait
        // sinon au middleware "guest" d'intercepter les tentatives suivantes avant même
        // qu'elles n'atteignent le throttle et fausserait le test.
        for ($i = 1; $i <= 6; $i++) {
            $this->post(route('register'), [
                'name' => 'Marie Curie',
                'email' => "marie{$i}@example.com",
                'password' => 'mot-de-passe-solide',
                'password_confirmation' => 'ne-correspond-pas',
            ]);
        }

        $response = $this->post(route('register'), [
            'name' => 'Marie Curie',
            'email' => 'marie7@example.com',
            'password' => 'mot-de-passe-solide',
            'password_confirmation' => 'ne-correspond-pas',
        ]);

        $response->assertStatus(429);
    }
}
