<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@exister-org.com'],
            [
                'name' => 'Administrateur Exister',
                'password' => 'ChangezMoi!2026',
                'role' => UserRole::Admin,
            ],
        );
    }
}
