<?php

namespace Database\Seeders;

use App\Models\Center;
use Illuminate\Database\Seeder;

class CenterSeeder extends Seeder
{
    public function run(): void
    {
        $centres = [
            ['Foyer Espérance', 'Yaoundé', 35],
            ['Orphelinat Saint-Vincent', 'Douala', 48],
        ];

        foreach ($centres as [$nom, $ville, $effectif]) {
            Center::updateOrCreate(
                ['name' => $nom],
                ['city' => $ville, 'residents_count' => $effectif],
            );
        }
    }
}
