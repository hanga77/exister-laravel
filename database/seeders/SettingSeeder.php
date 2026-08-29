<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $setting = Setting::current();
        $setting->update([
            'site_name' => 'Exister',
            'tagline' => "Soutenir les orphelinats, valoriser l'autonomie des enfants défavorisés",
            'contact_email' => 'info.exister@gmail.com',
            'contact_phone' => '+237 659 871 434',
            'address' => 'Bastos, à 50m du PNUD, Yaoundé - Cameroun',
            'facebook_url' => 'https://facebook.com/61564198685725',
        ]);

        if (! $setting->hasMedia('logo')) {
            $setting->addMedia(__DIR__.'/images/logo.png')
                ->preservingOriginal()
                ->toMediaCollection('logo');
        }
    }
}
