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

    public function test_isPlayable_est_faux_pour_un_lien_non_reconnu_sans_fichier(): void
    {
        $this->assertFalse(VideoEmbed::isPlayable('https://example.com/pas-une-video', null));
    }

    public function test_isPlayable_est_vrai_pour_un_lien_non_reconnu_avec_fichier(): void
    {
        $this->assertTrue(VideoEmbed::isPlayable('https://example.com/pas-une-video', 'https://cdn.example.com/video.mp4'));
    }

    public function test_isPlayable_est_vrai_pour_un_lien_reconnu(): void
    {
        $this->assertTrue(VideoEmbed::isPlayable('https://youtu.be/dQw4w9WgXcQ', null));
    }

    public function test_isPlayable_est_faux_sans_lien_ni_fichier(): void
    {
        $this->assertFalse(VideoEmbed::isPlayable(null, null));
    }
}
