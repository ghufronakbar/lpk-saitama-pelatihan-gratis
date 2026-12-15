<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwal TIDAK ditulis di sini. Hosting mematikan proc_open, yang dibutuhkan
// Schedule::command(), jadi cron cPanel memanggil perintahnya langsung.
// Daftar cron: docs/teknis/03-infra-cpanel.md#8-cron
