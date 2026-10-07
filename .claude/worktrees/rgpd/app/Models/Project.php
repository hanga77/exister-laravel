<?php

namespace App\Models;

use App\Enums\DonationStatus;
use App\Enums\ProjectStatus;
use App\Models\Concerns\HasSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Project extends Model implements HasMedia
{
    use HasFactory, HasSlug, InteractsWithMedia;

    protected $guarded = [];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('featured')->singleFile();
        $this->addMediaCollection('gallery');
        $this->addMediaCollection('video')->singleFile();
    }

    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'goal_amount' => 'decimal:2',
            'is_published' => 'boolean',
        ];
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ProjectUpdate::class);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function centers(): BelongsToMany
    {
        return $this->belongsToMany(Center::class);
    }

    public function collectedAmount(): string
    {
        return bcadd(
            (string) $this->donations()->where('status', DonationStatus::Successful)->sum('amount'),
            '0',
            2
        );
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }
}
