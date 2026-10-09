<?php

namespace Tests\Feature\Console;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminConnexionCommandsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://exister-org.com', 'session.driver' => 'database', 'session.domain' => null, 'session.secure' => true]);
    }

    public function test_le_diagnostic_ne_signale_rien_pour_un_admin_correct(): void
    {
        User::factory()->admin()->create(['email' => 'admin@exister-org.com', 'password' => 'mot-de-passe-solide']);

        $this->artisan('admin:diagnostic', ['--mot-de-passe' => 'mot-de-passe-solide'])
            ->expectsOutputToContain('Le mot de passe testé est le bon')
            ->expectsOutputToContain('Aucun problème détecté')
            ->assertSuccessful();
    }

    public function test_le_diagnostic_signale_un_compte_absent(): void
    {
        $this->artisan('admin:diagnostic')
            ->expectsOutputToContain('Aucun compte avec cet email')
            ->assertFailed();
    }

    public function test_le_diagnostic_signale_un_role_sans_acces_au_panel(): void
    {
        User::factory()->create(['email' => 'admin@exister-org.com']);

        $this->artisan('admin:diagnostic')
            ->expectsOutputToContain("Ce rôle n'a pas accès au panel")
            ->assertFailed();
    }

    public function test_le_diagnostic_signale_un_mot_de_passe_enregistre_en_clair(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@exister-org.com']);
        DB::table('users')->where('id', $admin->id)->update(['password' => 'saisi-en-clair']);

        $this->artisan('admin:diagnostic')
            ->expectsOutputToContain("n'est pas un hash valide")
            ->assertFailed();
    }

    public function test_le_diagnostic_signale_un_mauvais_mot_de_passe_et_un_site_en_http(): void
    {
        config(['app.url' => 'http://exister-org.com']);
        User::factory()->admin()->create(['email' => 'admin@exister-org.com', 'password' => 'mot-de-passe-solide']);

        $this->artisan('admin:diagnostic', ['--mot-de-passe' => 'autre-chose'])
            ->expectsOutputToContain("APP_URL n'est pas en https")
            ->expectsOutputToContain('SESSION_SECURE_COOKIE=true avec un site en http')
            ->expectsOutputToContain('Le mot de passe testé est incorrect')
            ->assertFailed();
    }

    public function test_redefinir_le_mot_de_passe(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@exister-org.com']);

        $this->artisan('admin:mot-de-passe', ['--mot-de-passe' => 'Nouveau-Mot-2026'])->assertSuccessful();

        $this->assertTrue(Hash::check('Nouveau-Mot-2026', $admin->fresh()->password));
    }

    public function test_redefinir_refuse_un_mot_de_passe_trop_court_ou_un_compte_absent(): void
    {
        User::factory()->admin()->create(['email' => 'admin@exister-org.com']);

        $this->artisan('admin:mot-de-passe', ['--mot-de-passe' => 'court'])->assertFailed();
        $this->artisan('admin:mot-de-passe', ['--email' => 'inconnu@example.com', '--mot-de-passe' => 'Nouveau-Mot-2026'])->assertFailed();
    }
}
