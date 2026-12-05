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

// Auto-complete: pesanan "disetujui" jadi "selesai" setelah tanggal pulang lewat.
// Dijalanakan dini hari supaya tanggal kemarin sudah benar-benar berlalu.
Schedule::command('booking:auto-complete')
    ->dailyAt('00:05')
    ->withoutOverlapping();

// Jaring pengaman sinkron status jadwal (tersedia/hampir_penuh/penuh).
// Perubahan harian sudah dilakukan controller; ini membersihkan sisa yang menyimpang.
Schedule::command('schedule:sync-status')
    ->dailyAt('00:15')
    ->withoutOverlapping();

// KEAMANAN — backup database harian (audit Des 2026): file .sql.gz disimpan di
// storage/app/backups, backup lebih dari7 hari otomatis dihapus.
// Cron yang sama (schedule:run) sudah dipakai command lain di atas.
// Manual: php artisan db:backup  —  detail: app/Console/Commands/BackupDatabase.php
Schedule::command('db:backup')
    ->dailyAt('01:30')
    ->withoutOverlapping();
