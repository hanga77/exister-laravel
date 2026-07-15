<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        Page::updateOrCreate(
            ['slug' => 'accueil'],
            [
                'title' => 'Accueil',
                'body' => '<p>Exister est une association de bienfaisance et humanitaire qui accompagne au quotidien des orphelinats et foyers sélectionnés au Cameroun : personnel qualifié en santé, éducation et restauration, et aménagement des centres d\'hébergement.</p>',
            ],
        );

        Page::updateOrCreate(
            ['slug' => 'a-propos'],
            [
                'title' => 'À propos',
                'body' => '<p>Notre mission : créer progressivement des conditions de vie favorables à l\'épanouissement des enfants orphelins et indigents, avec un accompagnement permanent plutôt que des dons ponctuels.</p>',
            ],
        );
    }
}
