<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

// Le terminal cPanel bloque tinker et les saisies interactives : le mot de passe est donc
// passé en option. Le changer ensuite depuis le panel évite qu'il reste dans l'historique.
class RedefinirMotDePasseAdmin extends Command
{
    protected $signature = 'admin:mot-de-passe
        {--email=admin@exister-org.com : Email du compte}
        {--mot-de-passe= : Nouveau mot de passe}';

    protected $description = "Redéfinit le mot de passe d'un compte (utile quand tinker est bloqué)";

    public function handle(): int
    {
        $motDePasse = (string) $this->option('mot-de-passe');

        $validation = Validator::make(['mot_de_passe' => $motDePasse], [
            'mot_de_passe' => ['required', Password::defaults()],
        ]);

        if ($validation->fails()) {
            $this->error('Mot de passe refusé : '.$validation->errors()->first());

            return self::FAILURE;
        }

        $utilisateur = User::where('email', $this->option('email'))->first();

        if (! $utilisateur) {
            $this->error('Aucun compte avec cet email.');

            return self::FAILURE;
        }

        $utilisateur->password = $motDePasse;
        $utilisateur->save();

        $this->info("Mot de passe de {$utilisateur->email} redéfini.");

        return self::SUCCESS;
    }
}
