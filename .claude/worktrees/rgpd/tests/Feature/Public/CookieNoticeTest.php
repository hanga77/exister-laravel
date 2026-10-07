<?php

namespace Tests\Feature\Public;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CookieNoticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_bandeau_cookies_est_present_sur_une_page_publique(): void
    {
        $response = $this->get('/');

        $response->assertSee('cookie', false);
        $response->assertSee(route('privacy'), false);
    }
}
