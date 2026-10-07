<?php

namespace Database\Seeders;

use App\Models\Center;
use Illuminate\Database\Seeder;

class CenterSeeder extends Seeder
{
    public function run(): void
    {
        $centres = [
            ['Foyer Espérance', 'Yaoundé', 35, 'Mireille Ndongo'],
            ['Orphelinat Saint-Vincent', 'Douala', 48, 'Samuel Owona'],
        ];

        foreach ($centres as [$nom, $ville, $effectif, $responsable]) {
            Center::updateOrCreate(
                ['name' => $nom],
                ['city' => $ville, 'residents_count' => $effectif, 'manager_name' => $responsable],
            );
        }
    }
}
