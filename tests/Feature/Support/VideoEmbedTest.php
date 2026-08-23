<?php

namespace Tests\Feature\Support;

use App\Support\VideoEmbed;
use Tests\TestCase;

class VideoEmbedTest extends TestCase
{
    public function test_embedUrl_reconnait_un_lien_youtube_watch(): void
    {
        $this->assertSame(
            'https://www.youtube.com/embed/dQw4w9WgXcQ',
            VideoEmbed::embedUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ')
        );
    }

    public function test_embedUrl_reconnait_un_lien_youtu_be(): void
    {
        $this->assertSame(
            'https://www.youtube.com/embed/dQw4w9WgXcQ',
            VideoEmbed::embedUrl('https://youtu.be/dQw4w9WgXcQ')
        );
    }

    public function test_embedUrl_reconnait_un_lien_vimeo(): void
    {
        $this->assertSame(
            'https://player.vimeo.com/video/76979871',
            VideoEmbed::embedUrl('https://vimeo.com/76979871')
        );
    }

    public function test_embedUrl_retourne_null_pour_un_lien_non_reconnu(): void
    {
        $this->assertNull(VideoEmbed::embedUrl('https://example.com/pas-une-video'));
    }

    public function test_embedUrl_retourne_null_pour_une_valeur_vide(): void
    {
        $this->assertNull(VideoEmbed::embedUrl(null));
        $this->assertNull(VideoEmbed::embedUrl(''));
    }
}
