<?php

namespace Database\Seeders;

use App\Models\TeamMember;
use Illuminate\Database\Seeder;

class TeamMemberSeeder extends Seeder
{
    public function run(): void
    {
        $equipe = [
            ['Biloa Ludovic', 'Fondateur & Coordonnateur Général', true],
            ['Foko Paul', 'Secrétaire Général', true],
            ['Tsanga Eric', 'Responsable des Projets', true],
            ['Biyong Claire', 'Responsable de la Communication', true],
            ['Kamga Marie', 'Membre de l\'équipe', false],
            ['Guemche Sandra', 'Membre de l\'équipe', false],
            ['Obam Mbonglougou Amelie Audrey', 'Program Planning & Health Promotion', false],
            ['Hanga Jean Francois', 'IT Coordinator', false],
        ];

        foreach ($equipe as [$nom, $fonction, $estDirigeant]) {
            TeamMember::updateOrCreate(
                ['name' => $nom],
                ['role_title' => $fonction, 'is_leadership' => $estDirigeant, 'is_published' => true],
            );
        }
    }
}
