<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Le code Laravel est dans ../exister (hors du dossier servi par le web).
if (file_exists($maintenance = __DIR__.'/../exister/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../exister/vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../exister/bootstrap/app.php';

// Le dossier public est public_html, pas exister/public.
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
