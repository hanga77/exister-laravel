<?php

namespace Database\Seeders;

use App\Models\Center;
use Illuminate\Database\Seeder;

// Photos reprises de l'ancien site, déjà réduites et sans métadonnées (pas de GPS).
// Ajoute seulement les photos absentes : relancer le seed ne crée pas de doublon et ne
// touche pas aux photos ajoutées depuis le panel.
class GallerySeeder extends Seeder
{
    private const DOSSIERS = [
        'acenamm' => 'Acenamm',
        'le-bon-berger' => 'Le Bon Berger',
        'foyer-ecole-des-enfants-aveugles' => 'Foyer École des Enfants Aveugles, Malvoyants et Abandonnés',
        'alfa' => 'ALFA – Association Life for All',
    ];

    public function run(): void
    {
        foreach (self::DOSSIERS as $dossier => $nomCentre) {
            $centre = Center::where('name', $nomCentre)->first();

            if (! $centre) {
                continue;
            }

            $dejaPresentes = $centre->getMedia('gallery')->pluck('file_name');

            foreach (glob(__DIR__."/images/gallery/{$dossier}/*.jpg") as $chemin) {
                if ($dejaPresentes->contains(basename($chemin))) {
                    continue;
                }

                $centre->addMedia($chemin)->preservingOriginal()->toMediaCollection('gallery');
            }
        }
    }
}
