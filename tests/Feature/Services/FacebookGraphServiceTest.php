<?php

namespace Tests\Feature\Services;

use App\Models\Activity;
use App\Services\Facebook\FacebookGraphService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class FacebookGraphServiceTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): string
    {
        return __DIR__.'/../../fixtures/test-image.jpg';
    }

    public function test_publishActivity_avec_photo_publie_sur_lendpoint_photos(): void
    {
        Http::fake([
            '*/photos' => Http::response(['post_id' => 'PAGE_123_456'], 200),
        ]);

        $activite = Activity::factory()->create([
            'title' => 'Distribution de vivres',
            'description' => 'Une belle journée.',
        ]);
        $activite->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('gallery');

        $postId = app(FacebookGraphService::class)->publishActivity($activite);

        $this->assertSame('PAGE_123_456', $postId);

        Http::assertSent(function ($request) use ($activite) {
            return str_contains($request->url(), '/photos')
                && $request['caption'] === "Distribution de vivres\n\nUne belle journée."
                && $request['url'] === $activite->getFirstMediaUrl('gallery');
        });
    }

    public function test_publishActivity_sans_photo_publie_sur_lendpoint_feed(): void
    {
        Http::fake([
            '*/feed' => Http::response(['id' => 'PAGE_123_789'], 200),
        ]);

        $activite = Activity::factory()->create([
            'title' => 'Réunion de préparation',
            'description' => 'Point avec l\'équipe locale.',
        ]);

        $postId = app(FacebookGraphService::class)->publishActivity($activite);

        $this->assertSame('PAGE_123_789', $postId);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/feed')
                && $request['message'] === "Réunion de préparation\n\nPoint avec l'équipe locale.";
        });
    }

    public function test_publishActivity_sans_description_n_ajoute_pas_de_saut_de_ligne(): void
    {
        Http::fake([
            '*/feed' => Http::response(['id' => 'PAGE_123_000'], 200),
        ]);

        $activite = Activity::factory()->create([
            'title' => 'Visite surprise',
            'description' => null,
        ]);

        app(FacebookGraphService::class)->publishActivity($activite);

        Http::assertSent(fn ($request) => $request['message'] === 'Visite surprise');
    }

    public function test_publishActivity_leve_une_exception_si_facebook_refuse(): void
    {
        Http::fake([
            '*/feed' => Http::response(['error' => ['message' => 'Invalid OAuth access token']], 401),
        ]);

        $activite = Activity::factory()->create(['description' => null]);

        $this->expectException(RuntimeException::class);

        app(FacebookGraphService::class)->publishActivity($activite);
    }

    public function test_publishActivity_avec_photo_leve_une_exception_si_post_id_absent_de_la_reponse_200(): void
    {
        Http::fake([
            '*/photos' => Http::response(['ok' => true], 200),
        ]);

        $activite = Activity::factory()->create(['description' => null]);
        $activite->addMedia($this->fixture())->preservingOriginal()->toMediaCollection('gallery');

        $this->expectException(RuntimeException::class);

        app(FacebookGraphService::class)->publishActivity($activite);
    }

    public function test_publishActivity_sans_photo_leve_une_exception_si_id_absent_de_la_reponse_200(): void
    {
        Http::fake([
            '*/feed' => Http::response(['ok' => true], 200),
        ]);

        $activite = Activity::factory()->create(['description' => null]);

        $this->expectException(RuntimeException::class);

        app(FacebookGraphService::class)->publishActivity($activite);
    }
}
