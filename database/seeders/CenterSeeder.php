<?php

namespace Database\Seeders;

use App\Models\Center;
use Illuminate\Database\Seeder;

class CenterSeeder extends Seeder
{
    public function run(): void
    {
        $centres = [
            [
                'Acenamm',
                'Yaoundé',
                50,
                "Association centre d'accueil et orphelinat Maman Monique, qui lutte contre la délinquance juvénile et la pauvreté. Situé au quartier Nkoa Abang, Yaoundé. « Solidarité — Travail — Progrès ». Contact : +237 672 175 670.",
            ],
            [
                'Le Bon Berger',
                'Yaoundé',
                50,
                'Centre d\'accueil situé au quartier Nkoabang, Yaoundé. Contact : +237 699 907 936.',
            ],
            // Visités lors des premières descentes (rapport d'activités 2022–2025). Effectif
            // inconnu à ce jour : à compléter dans le panel.
            [
                'Foyer École des Enfants Aveugles, Malvoyants et Abandonnés',
                'Yaoundé',
                null,
                'Foyer École des Enfants Aveugles, Malvoyants et Abandonnés, situé au quartier Nlongkak, Yaoundé.',
            ],
            [
                'ALFA – Association Life for All',
                'Yaoundé',
                null,
                'ALFA (Association Life for All), située au quartier Manguier, Yaoundé.',
            ],
        ];

        foreach ($centres as [$nom, $ville, $effectif, $description]) {
            Center::updateOrCreate(
                ['name' => $nom],
                ['city' => $ville, 'residents_count' => $effectif, 'description' => $description],
            );
        }

        Center::whereNotIn('name', array_column($centres, 0))->delete();
    }
}
