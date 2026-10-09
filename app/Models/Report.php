<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\File;

class Report extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    // Contrôle par extension et non par type MIME : selon le serveur, un .docx ou un .pptx
    // est souvent détecté comme une simple archive zip. L'extension est aussi ce qui
    // empêche de déposer un .php ou un .html exécuté/affiché depuis le stockage public.
    public const EXTENSIONS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'odt', 'odp', 'ods'];

    public const MAX_SIZE_KB = 20 * 1024;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('document')
            ->singleFile()
            ->acceptsFile(fn (File $file) => in_array(
                strtolower(pathinfo($file->name, PATHINFO_EXTENSION)),
                self::EXTENSIONS,
                true,
            ));
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }
}
