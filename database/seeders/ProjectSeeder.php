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
        // Projets menés dans les deux centres accompagnés, pas dans tous les centres connus.
        $centreIds = Center::whereIn('name', ['Acenamm', 'Le Bon Berger'])->pluck('id');
        $acenammId = Center::where('name', 'Acenamm')->value('id');
        $bonBergerId = Center::where('name', 'Le Bon Berger')->value('id');

        $projets = [
            [
                'titre' => 'Travaux et réaménagement du dortoir',
                'sous_titre' => "Redonner un cadre de vie digne aux pensionnaires du Bon Berger",
                'description' => "Pour ce foyer de plus de 80 pensionnaires, dormant entassés dans de petites chambres, nous nous intéressons à un compartiment utilisé comme dortoir, tombé en ruine depuis quelques années, afin de désengorger les chambres déjà surchargées.\n\nComme tous les centres d'hébergement de ce genre, ce foyer manque de moyens financiers déjà pour nourrir les enfants. Autant privilégier l'indispensable, un petit repas, source de vie, au confort de bien dormir.",
                'statut' => ProjectStatus::Ongoing,
                'objectif' => 2340000,
                'devise' => 'XAF',
                'centres' => [$bonBergerId],
                'image' => 'dortoir-bonberger.jpg',
            ],
            [
                'titre' => "Travaux et réaménagement des cuisines et de l'espace loisirs",
                'sous_titre' => "Aménager une cuisine fonctionnelle et sécurisée pour Acenamm",
                'description' => "Ce centre d'accueil connaît un véritable problème pour la cuisson des repas au quotidien, faute de cuisine aménagée ou opérationnelle. L'établissement dispose de deux cuisines : une moderne, non aménagée et sans équipement, et une autre traditionnelle, dont les travaux ont été arrêtés faute de moyens financiers.\n\nCette dernière, plus pratique à l'utilisation avec des moyens rudimentaires (feu de bois, charbon), est dans un état difficile d'exploitation, exposée aux intempéries et sans aucune sécurité. D'où l'urgence de remédier à cette situation. À cela s'ajoute la salle de loisirs et d'étude, dans les mêmes conditions.",
                'statut' => ProjectStatus::Ongoing,
                'objectif' => 5265000,
                'devise' => 'XAF',
                'centres' => [$acenammId],
                'image' => 'cuisine-acenamm.jpg',
            ],
            [
                'titre' => 'Construction des toilettes',
                'sous_titre' => 'Amélioration des conditions sanitaires pour les enfants',
                'description' => "Remise aux normes sanitaires des blocs toilettes des centres accompagnés, pour offrir aux enfants des conditions d'hygiène décentes.",
                'statut' => ProjectStatus::Ongoing,
                'objectif' => null,
                'devise' => 'XAF',
                'centres' => $centreIds,
                'image' => 'construction-toilettes.jpg',
            ],
            [
                'titre' => 'Rénovation des dortoirs',
                'sous_titre' => 'Offrir un meilleur cadre de vie aux orphelins',
                'description' => "Aménagement des chambres et de la literie des orphelinats accompagnés, pour un cadre de vie plus digne.",
                'statut' => ProjectStatus::Ongoing,
                'objectif' => null,
                'devise' => 'XAF',
                'centres' => $centreIds,
                'image' => 'renovation-dortoirs.jpg',
            ],
            [
                'titre' => "Programme d'éducation",
                'sous_titre' => 'Mise en place de cours de soutien scolaire',
                'description' => "Organisation de séances de soutien scolaire pour accompagner la réussite des enfants pris en charge par nos centres partenaires.",
                'statut' => ProjectStatus::Ongoing,
                'objectif' => null,
                'devise' => 'XAF',
                'centres' => $centreIds,
                'image' => 'programme-education.jpg',
            ],
            [
                'titre' => 'Autonomie en électricité et en eau',
                'sous_titre' => "Construction et installation des éléments d'eau et d'électricité pour l'orphelinat",
                'description' => "Forages, adduction d'eau potable et installations électriques pour rendre les centres accompagnés autonomes.",
                'statut' => ProjectStatus::Upcoming,
                'objectif' => 15000,
                'devise' => 'EUR',
                'centres' => $centreIds,
                'image' => 'autonomie-electricite.jpg',
            ],
            [
                'titre' => "Création d'un potager",
                'sous_titre' => "Développer l'autosuffisance alimentaire",
                'description' => "Mise en place d'un potager pour permettre aux centres accompagnés de produire une partie de leur alimentation.",
                'statut' => ProjectStatus::Upcoming,
                'objectif' => 8000,
                'devise' => 'EUR',
                'centres' => $centreIds,
                'image' => 'creation-potager.webp',
            ],
            [
                'titre' => 'Atelier de formation professionnelle',
                'sous_titre' => "Préparer les jeunes à l'insertion professionnelle",
                'description' => "Ateliers de formation professionnelle pour préparer les jeunes accompagnés à l'insertion dans le monde du travail.",
                'statut' => ProjectStatus::Upcoming,
                'objectif' => 12000,
                'devise' => 'EUR',
                'centres' => $centreIds,
                'image' => 'atelier-formation.jpg',
            ],
        ];

        foreach ($projets as $projet) {
            $modele = Project::updateOrCreate(
                ['title' => $projet['titre']],
                [
                    'subtitle' => $projet['sous_titre'],
                    'description' => $projet['description'],
                    'status' => $projet['statut'],
                    'goal_amount' => $projet['objectif'],
                    'currency' => $projet['devise'],
                    'is_published' => true,
                ],
            );

            $modele->centers()->sync($projet['centres']);

            if (! $modele->hasMedia('featured')) {
                $modele->addMedia(__DIR__.'/images/projects/'.$projet['image'])
                    ->preservingOriginal()
                    ->toMediaCollection('featured');
            }
        }

        Project::whereNotIn('title', array_column($projets, 'titre'))->delete();
    }
}
