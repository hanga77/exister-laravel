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
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'site_name' => 'Exister',
            'tagline' => 'Accompagner durablement les orphelinats et foyers du Cameroun',
        ]);
    }
}
