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
                'body' => '<p>EXISTER a été créé pour soutenir les orphelinats et favoriser la valorisation, l\'intégration et l\'autonomisation des orphelins et des enfants défavorisés.</p>'
                    .'<p>Tout est parti d\'un constat de son fondateur, M. Biloa Ludovic : reverser 10% de ses revenus mensuels à des orphelinats ne suffisait pas. Les dons ponctuels, aussi généreux soient-ils, ne répondaient pas aux besoins réels et quotidiens de ces établissements. C\'est ce constat qui a conduit à la création d\'EXISTER, un système d\'accompagnement permanent plutôt qu\'un geste occasionnel.</p>'
                    .'<p>Notre mission repose sur quatre piliers : un accompagnement continu et un suivi quotidien des orphelinats sélectionnés ; le placement de personnel qualifié en santé, en éducation et en restauration ; la mise en place de conditions favorables à l\'épanouissement des enfants ; et la réhabilitation des centres d\'hébergement pour des environnements sûrs et dignes.</p>'
                    .'<p>Notre objectif : transformer la vie des orphelins et des enfants défavorisés en leur offrant non seulement un soutien matériel, mais aussi les outils et l\'environnement nécessaires pour construire un avenir meilleur.</p>',
            ],
        );
    }
}
