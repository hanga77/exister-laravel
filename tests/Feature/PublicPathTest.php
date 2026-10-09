<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicPathTest extends TestCase
{
    public function test_public_path_redirige_le_dossier_public_vers_public_html(): void
    {
        $original = public_path();
        config(['exister.public_path' => '/home/existe5396/public_html']);

        (new \App\Providers\AppServiceProvider($this->app))->register();

        $this->assertSame('/home/existe5396/public_html/storage', public_path('storage'));

        $this->app->usePublicPath($original);
    }

    public function test_sans_public_path_le_dossier_public_reste_celui_du_projet(): void
    {
        config(['exister.public_path' => null]);

        (new \App\Providers\AppServiceProvider($this->app))->register();

        $this->assertSame(base_path('public'), public_path());
    }
}
