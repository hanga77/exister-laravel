<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

trait HasSlug
{
    protected static function bootHasSlug(): void
    {
        static::creating(function (Model $model) {
            if (! empty($model->slug)) {
                return;
            }

            $source = property_exists($model, 'slugSourceField') ? $model->slugSourceField : 'title';
            $base = Str::slug($model->{$source});
            $slug = $base;
            $i = 2;

            while (static::where('slug', $slug)->exists()) {
                $slug = "{$base}-{$i}";
                $i++;
            }

            $model->slug = $slug;
        });
    }
}
