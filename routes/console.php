<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat pelunasan DP — detail di app/Console/Commands/RemindDp.php.
// Produksi pasang cron: * * * * * php artisan schedule:run
Schedule::command('booking:remind-dp')
    ->dailyAt('09:00')
    ->withoutOverlapping();
