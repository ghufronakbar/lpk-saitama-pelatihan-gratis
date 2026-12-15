<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Dijalankan oleh cron cPanel: * * * * * php artisan schedule:run (docs/teknis/03-infra-cpanel.md).
Schedule::command('app:prune-orphan-documents')->dailyAt('02:00')->withoutOverlapping();
