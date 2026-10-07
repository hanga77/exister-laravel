<?php

namespace Database\Seeders;

use App\Enums\ProjectStatus;
use App\Models\Center;
use App\Models\Project;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $projets = [
            ['Réhabilitation des dortoirs', 'Aménagement des chambres et literie des orphelinats', ProjectStatus::Ongoing],
            ['Réhabilitation des toilettes', 'Remise aux normes sanitaires des blocs toilettes', ProjectStatus::Ongoing],
            ['Autonomie en eau', 'Forages et adduction d\'eau potable pour les centres', ProjectStatus::Upcoming],
            ['Autonomie en électricité', 'Installations solaires pour les foyers accompagnés', ProjectStatus::Upcoming],
        ];

        $centreIds = Center::query()->pluck('id');

        foreach ($projets as [$titre, $sousTitre, $statut]) {
            $projet = Project::updateOrCreate(
                ['title' => $titre],
                ['subtitle' => $sousTitre, 'status' => $statut, 'is_published' => true],
            );

            // Chaque projet doit être associé à au moins un orphelinat.
            $projet->centers()->sync($centreIds);
        }
    }
}
