<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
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

        $response = $this->post('/register', [
            'name' => 'Marie Curie',
            'email' => 'marie@example.com',
            'password' => 'mot-de-passe-solide',
            'password_confirmation' => 'mot-de-passe-solide',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'marie@example.com', 'referred_by' => null]);
        Notification::assertSentTo(User::where('email', 'marie@example.com')->first(), VerifyEmail::class);
    }

    public function test_un_visiteur_peut_s_inscrire_avec_un_code_de_parrainage_valide(): void
    {
        Notification::fake();
        $parrain = User::factory()->create();

        $this->post('/register', [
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

        $response = $this->post('/register', [
            'name' => 'Marie Curie',
            'email' => 'marie@example.com',
            'password' => 'mot-de-passe-solide',
            'password_confirmation' => 'mot-de-passe-solide',
            'referral_code' => 'INEXISTANT',
        ]);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'marie@example.com', 'referred_by' => null]);
    }

    public function test_un_membre_non_verifie_ne_peut_pas_acceder_a_mon_compte(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get('/mon-compte')->assertRedirect(route('verification.notice'));
    }

    public function test_un_membre_verifie_peut_se_connecter(): void
    {
        $user = User::factory()->create(['password' => bcrypt('mot-de-passe-solide')]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'mot-de-passe-solide',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/mon-compte');
    }

    public function test_la_route_confirm_password_n_existe_plus(): void
    {
        $this->assertFalse(Route::has('password.confirm'));

        $user = User::factory()->create();
        $this->actingAs($user)->get('/confirm-password')->assertNotFound();
    }
}
