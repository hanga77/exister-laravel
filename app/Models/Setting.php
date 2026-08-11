<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Setting extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $guarded = [];

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
        $this->addMediaCollection('favicon')->singleFile();
        $this->addMediaCollection('loader')->singleFile();
        $this->addMediaCollection('default_avatar')->singleFile();
        $this->addMediaCollection('default_placeholder')->singleFile();
    }

    public function defaultAvatarUrl(): string
    {
        return $this->getFirstMediaUrl('default_avatar') ?: asset('images/defaults/placeholder-avatar.svg');
    }

    public function defaultPlaceholderUrl(): string
    {
        return $this->getFirstMediaUrl('default_placeholder') ?: asset('images/defaults/placeholder-content.svg');
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'site_name' => 'Exister',
            'tagline' => 'Accompagner durablement les orphelinats et foyers du Cameroun',
        ]);
    }
}
