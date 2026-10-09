<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\File;

class Report extends Model implements HasMedia
{
    use HasFactory, HasSlug, InteractsWithMedia;

    // Les rapports se lisent sur le site (liseuse intégrée) : seul le PDF s'affiche dans
    // tous les navigateurs, téléphones compris. Les PowerPoint/Word sont exportés en PDF
    // avant le dépôt.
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
            ->acceptsFile(fn (File $file) => $file->mimeType === 'application/pdf'
                && strtolower(pathinfo($file->name, PATHINFO_EXTENSION)) === 'pdf');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeReadable(Builder $query): Builder
    {
        return $query->published()
            ->whereHas('media', fn (Builder $media) => $media->where('collection_name', 'document'));
    }
}
