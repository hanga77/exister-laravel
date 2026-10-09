<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

// Rattrapage : avant config/filament.php, les fichiers envoyés depuis le panel partaient
// sur le disque privé « local ». Déplace leur dossier (fichier + conversions) vers le
// disque public. Sans effet sur les fichiers déjà publics : on peut la relancer.
class RendrePublicsLesMedias extends Command
{
    protected $signature = 'media:rendre-publics';

    protected $description = 'Déplace vers le disque public les fichiers du panel restés sur le disque privé';

    // Collections dont le contenu est fait pour être affiché sur le site. Un fichier
    // d'une autre collection resté privé n'est jamais rendu public par erreur.
    private const COLLECTIONS_PUBLIQUES = [
        'document', 'logo', 'favicon', 'loader', 'default_avatar', 'default_placeholder',
        'featured', 'gallery', 'hero', 'image', 'photo', 'manager_photo', 'video',
    ];

    public function handle(): int
    {
        $prive = Storage::disk('local');
        $public = Storage::disk('public');
        $deplaces = 0;
        $echecs = 0;

        Media::where('disk', 'local')->whereIn('collection_name', self::COLLECTIONS_PUBLIQUES)->each(function (Media $media) use ($prive, $public, &$deplaces, &$echecs) {
            $dossier = dirname($media->getPathRelativeToRoot());

            // Un dossier créé par le serveur web peut être illisible depuis le terminal
            // cPanel : on le signale et on continue avec les autres fichiers.
            try {
                foreach ($prive->allFiles($dossier) as $fichier) {
                    $public->writeStream($fichier, $prive->readStream($fichier));
                    $prive->delete($fichier);
                }

                $prive->deleteDirectory($dossier);
            } catch (\Throwable) {
                $echecs++;
                $this->warn("  ! {$media->file_name} : dossier illisible, renvoyez ce fichier depuis le panel.");

                return;
            }

            $media->disk = 'public';
            if ($media->conversions_disk === 'local') {
                $media->conversions_disk = 'public';
            }
            $media->save();

            $deplaces++;
            $this->line("  · {$media->file_name}");
        });

        $this->info("{$deplaces} fichier(s) déplacé(s) vers le disque public.");

        if ($echecs > 0) {
            $this->warn("{$echecs} fichier(s) non déplacé(s) : renvoyez-les depuis le panel.");
        }

        return self::SUCCESS;
    }
}
