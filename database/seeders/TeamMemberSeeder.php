<?php

namespace Database\Seeders;

use App\Models\TeamMember;
use Illuminate\Database\Seeder;

class TeamMemberSeeder extends Seeder
{
    public function run(): void
    {
        $equipe = [
            ['Biloa Ludovic', 'Fondateur & Coordonnateur Général', true, 'biloa.jpg'],
            ['Foko Paul', 'Secrétaire Général', true, null],
            ['Tsanga Eric', 'Responsable des Projets', true, null],
            ['Biyong Claire', 'Responsable de la Communication', true, null],
            ['Kamga Marie', 'Membre de l\'équipe', false, null],
            ['Guemche Sandra', 'Membre de l\'équipe', false, 'sandra.jpg'],
            ['Obam Mbonglougou Amelie Audrey', 'Planification de programmes et promotion de la santé', false, 'audrey.jpg'],
            ['Hanga Jean Francois', 'Coordinateur informatique', false, 'hanga.jpg'],
        ];

        foreach ($equipe as [$nom, $fonction, $estDirigeant, $photo]) {
            $membre = TeamMember::updateOrCreate(
                ['name' => $nom],
                ['role_title' => $fonction, 'is_leadership' => $estDirigeant, 'is_published' => true],
            );

            if ($photo && ! $membre->hasMedia('photo')) {
                $membre->addMedia(__DIR__.'/images/team/'.$photo)
                    ->preservingOriginal()
                    ->toMediaCollection('photo');
            }
        }
    }
}
