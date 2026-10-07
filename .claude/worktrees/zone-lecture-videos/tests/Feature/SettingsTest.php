<?php

namespace Tests\Feature;

use App\Filament\Pages\ManageSettings;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_setting_current_cree_un_singleton_avec_valeurs_par_defaut(): void
    {
        $this->assertSame(0, Setting::query()->count());

        $setting = Setting::current();

        $this->assertSame(1, Setting::query()->count());
        $this->assertSame('Exister', $setting->site_name);
        $this->assertSame($setting->id, Setting::current()->id);
    }

    public function test_un_admin_peut_acceder_a_la_page_reglages(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->get('/admin/manage-settings')->assertOk();
    }

    public function test_un_editeur_ne_peut_pas_acceder_a_la_page_reglages(): void
    {
        $this->actingAs(User::factory()->editor()->create());

        $this->get('/admin/manage-settings')->assertForbidden();
    }

    public function test_un_admin_peut_enregistrer_les_reglages(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageSettings::class)
            ->fillForm([
                'site_name' => 'Exister Cameroun',
                'tagline' => 'Une vie meilleure pour chaque enfant',
                'contact_email' => 'info.exister@gmail.com',
                'contact_phone' => '+237 659 871 434',
                'address' => 'Bastos, à 50m du PNUD, Yaoundé - Cameroun',
                'facebook_url' => 'https://facebook.com/61564198685725',
                'whatsapp_number' => '+237 659 871 434',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $setting = Setting::current();

        $this->assertSame('Exister Cameroun', $setting->site_name);
        $this->assertSame('info.exister@gmail.com', $setting->contact_email);
    }
}
