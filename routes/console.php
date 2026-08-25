<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('donations:recheck-pending-campay')->everyFifteenMinutes();
Schedule::command('donations:send-campay-reminders')->daily();
Schedule::command('rgpd:purge-donnees-expirees')->daily();
