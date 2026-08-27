<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->admin()->create());
    }

    public static function contentIndexPages(): array
    {
        return [
            ['/admin/projects'],
            ['/admin/posts'],
            ['/admin/events'],
            ['/admin/pages'],
            ['/admin/testimonials'],
            ['/admin/partners'],
            ['/admin/users'],
            ['/admin/activities'],
        ];
    }

    /** @dataProvider contentIndexPages */
    public function test_les_pages_d_index_contenu_repondent(string $url): void
    {
        $this->get($url)->assertOk();
    }

    public static function engagementIndexPages(): array
    {
        return [
            ['/admin/donations'],
            ['/admin/donation-pledges'],
            ['/admin/in-kind-donations'],
            ['/admin/memberships'],
            ['/admin/referral-credits'],
            ['/admin/volunteers'],
            ['/admin/newsletter-subscribers'],
            ['/admin/contact-messages'],
        ];
    }

    /** @dataProvider engagementIndexPages */
    public function test_les_pages_d_index_engagement_repondent(string $url): void
    {
        $this->get($url)->assertOk();
    }
}
