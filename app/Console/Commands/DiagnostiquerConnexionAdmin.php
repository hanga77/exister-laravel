<?php

namespace App\Console\Commands;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

// Le terminal cPanel bloque tinker : cette commande rassemble les vérifications utiles
// quand un compte n'arrive pas à se connecter au panel, sans jamais afficher de secret.
class DiagnostiquerConnexionAdmin extends Command
{
    protected $signature = 'admin:diagnostic
        {--email=admin@exister-org.com : Email du compte à vérifier}
        {--mot-de-passe= : Mot de passe à tester (facultatif, jamais affiché)}';

    protected $description = "Explique pourquoi un compte n'arrive pas à se connecter au panel admin";

    private int $problemes = 0;

    public function handle(): int
    {
        $this->line('Configuration');
        $this->verifier(filled(config('app.key')), 'APP_KEY est défini', 'APP_KEY est vide : lancez artisan key:generate --force');

        $urlApp = (string) config('app.url');
        $this->verifier(str_starts_with($urlApp, 'https://'), "APP_URL est en https ({$urlApp})", "APP_URL n'est pas en https ({$urlApp}) : mettez APP_URL=https://exister-org.com dans .env");

        if (app()->configurationIsCached()) {
            $this->warn('  ! La configuration est en cache : après toute modification du .env, lancez artisan optimize:clear');
        }

        $this->newLine();
        $this->line('Session');
        $pilote = config('session.driver');
        $this->line("  · Pilote de session : {$pilote}");

        if ($pilote === 'database') {
            $this->verifier(Schema::hasTable(config('session.table', 'sessions')), 'La table des sessions existe', "La table des sessions n'existe pas : lancez artisan migrate --force");
        }

        $cookieSecurise = config('session.secure');
        $this->verifier(
            ! ($cookieSecurise && str_starts_with($urlApp, 'http://')),
            'Le cookie de session est compatible avec APP_URL',
            'SESSION_SECURE_COOKIE=true avec un site en http : le navigateur jette le cookie et la connexion ne tient pas',
        );

        $domaine = config('session.domain');
        $hote = parse_url($urlApp, PHP_URL_HOST);
        $this->verifier(
            blank($domaine) || str_ends_with((string) $hote, ltrim((string) $domaine, '.')),
            'SESSION_DOMAIN est vide ou correspond au site',
            "SESSION_DOMAIN={$domaine} ne correspond pas à {$hote} : laissez SESSION_DOMAIN vide",
        );

        $this->newLine();
        $email = (string) $this->option('email');
        $this->line("Compte {$email}");

        $utilisateur = User::where('email', $email)->first();

        if (! $utilisateur) {
            $this->error("  ✗ Aucun compte avec cet email : lancez artisan db:seed --class=AdminUserSeeder --force (pour admin@exister-org.com)");

            return self::FAILURE;
        }

        $this->line("  · Rôle : {$utilisateur->role->value}");
        $this->verifier($utilisateur->canAccessPanel(Filament::getPanel('admin')), 'Ce rôle a accès au panel', "Ce rôle n'a pas accès au panel (403) : lancez artisan db:seed --class=AdminUserSeeder --force pour remettre le rôle admin");

        $algorithme = Hash::info($utilisateur->password)['algoName'] ?? 'unknown';
        $this->verifier($algorithme !== 'unknown', "Le mot de passe est bien chiffré ({$algorithme})", "Le mot de passe stocké n'est pas un hash valide (saisi en clair dans phpMyAdmin ?) : redéfinissez-le avec artisan admin:mot-de-passe");

        if (filled($this->option('mot-de-passe'))) {
            $this->verifier(
                Hash::check((string) $this->option('mot-de-passe'), $utilisateur->password),
                'Le mot de passe testé est le bon',
                'Le mot de passe testé est incorrect : redéfinissez-le avec artisan admin:mot-de-passe',
            );
        }

        $this->newLine();

        if ($this->problemes === 0) {
            $this->info("Aucun problème détecté. Si la connexion échoue encore, notez le message exact affiché et consultez storage/logs/laravel.log.");

            return self::SUCCESS;
        }

        $this->error("{$this->problemes} problème(s) détecté(s), corrigez-les dans l'ordre ci-dessus.");

        return self::FAILURE;
    }

    private function verifier(bool $ok, string $succes, string $echec): void
    {
        if ($ok) {
            $this->info("  ✓ {$succes}");

            return;
        }

        $this->problemes++;
        $this->error("  ✗ {$echec}");
    }
}
