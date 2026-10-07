<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // La base de test est isolee (SQLite en memoire), mais Spatie MediaLibrary
        // ecrit les fichiers sur le vrai disque local par defaut. Comme les ID media
        // repartent de 1 dans chaque base independamment, un test qui uploade un
        // fichier peut ecraser un vrai fichier uploade en local (deja arrive avec
        // Setting::logo/favicon/loader). Storage::fake() isole totalement les tests
        // du disque reel.
        Storage::fake('public');
    }
}
