<?php

namespace App\Services\Facebook;

use App\Models\Activity;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class FacebookGraphService
{
    private string $pageId;
    private string $accessToken;

    public function __construct(
        string $pageId = '',
        string $accessToken = '',
    ) {
        $this->pageId = $pageId ?: (string) config('services.facebook.page_id');
        $this->accessToken = $accessToken ?: (string) config('services.facebook.page_access_token');
    }

    public function publishActivity(Activity $activity): string
    {
        $message = $activity->description
            ? "{$activity->title}\n\n{$activity->description}"
            : $activity->title;

        $photoUrl = $activity->getFirstMediaUrl('gallery');

        if ($photoUrl) {
            $response = Http::asForm()->post("https://graph.facebook.com/v19.0/{$this->pageId}/photos", [
                'url' => $photoUrl,
                'caption' => $message,
                'access_token' => $this->accessToken,
            ]);

            if (! $response->successful()) {
                throw new RuntimeException('Publication Facebook (photo) a échoué: '.$response->body());
            }

            $postId = (string) $response->json('post_id');

            if ($postId === '') {
                throw new RuntimeException('Publication Facebook (photo): identifiant de post absent de la réponse.');
            }

            return $postId;
        }

        $response = Http::asForm()->post("https://graph.facebook.com/v19.0/{$this->pageId}/feed", [
            'message' => $message,
            'access_token' => $this->accessToken,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Publication Facebook a échoué: '.$response->body());
        }

        $postId = (string) $response->json('id');

        if ($postId === '') {
            throw new RuntimeException('Publication Facebook: identifiant de post absent de la réponse.');
        }

        return $postId;
    }
}
