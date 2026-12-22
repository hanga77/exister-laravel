<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@exister-org.com']);
        $isNewAdmin = ! $admin->exists;

        $admin->fill([
            'name' => 'Administrateur Exister',
            'role' => UserRole::Admin,
        ]);

        // Le mot de passe n'est initialisé qu'à la création : un ré-exécution
        // de db:seed ne doit jamais écraser un mot de passe déjà changé.
        if ($isNewAdmin) {
            $admin->password = (config('exister.admin_seed_password') ?? throw new \RuntimeException('Set ADMIN_SEED_PASSWORD in .env before running the seeder.'));
        }

        $admin->save();
    }
}
