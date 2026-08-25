<?php

namespace Tests\Feature\Public;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoMetaTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_page_publique_a_une_meta_description(): void
    {
        Setting::current()->update(['tagline' => 'Notre mission en une phrase']);

        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="description" content="Notre mission en une phrase">', false);
    }

    public function test_une_page_publique_a_les_balises_open_graph_et_twitter_card(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('property="og:title"', false);
        $response->assertSee('property="og:description"', false);
        $response->assertSee('property="og:image"', false);
        $response->assertSee('property="og:type" content="website"', false);
        $response->assertSee('property="og:url"', false);
        $response->assertSee('name="twitter:card" content="summary_large_image"', false);
        $response->assertSee('name="twitter:title"', false);
        $response->assertSee('name="twitter:description"', false);
        $response->assertSee('name="twitter:image"', false);
    }

    public function test_une_page_publique_contient_le_json_ld_organisation(): void
    {
        Setting::current()->update([
            'site_name' => 'Exister Test',
            'contact_email' => 'contact@exister-test.org',
            'contact_phone' => '+237600000000',
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('"@type":"NGO"', false);
        $response->assertSee('"name":"Exister Test"', false);
        $response->assertSee('"email":"contact@exister-test.org"', false);
        $response->assertSee('"telephone":"+237600000000"', false);
    }

    public function test_le_json_ld_organisation_n_echappe_pas_les_accents_en_unicode(): void
    {
        Setting::current()->update(['site_name' => 'Association Éducation']);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('"name":"Association Éducation"', false);
        $response->assertDontSee('u00e9', false);
    }
}
