<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // KEAMANAN: APP_URL https (produksi) -> semua URL dibangun https,
        // cookie sesi ikut terlindungi. Localhost http tidak terpengaruh.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        // KEAMANAN: throttle ganti password — 5 percobaan per menit per akun.
        // Mencegah sesi yang dicuri menebak password lama secara buta.
        //
        // Pakai NAMED limiter, bukan "throttle:5,1" inline: kunci throttle
        // inline untuk user login = user ID saja tanpa nama route, jadi
        // hitungannya akan bocor ke route booking/custom yang juga inline
        // (kondisi bawaan Laravel — lihat ThrottleRequests::
        // resolveRequestSignature).
        RateLimiter::for('password-change', function (Request $request) {
            return Limit::perMinute(5)->by(
                $request->user()?->getAuthIdentifier() ?: 'guest:'.$request->ip()
            );
        });

        // Catatan: throttle kode OTP dua faktor TIDAK memakai named limiter di
        // sini, tapi dihitung langsung di dalam App\Http\Middleware\
        // RequireTwoFactor. Alasannya urutan middleware route 2FA:
        // auth -> 2fa -> role -> throttle — pipeline berhenti di '2fa' begitu
        // kode salah, jadi throttle yang dipasang di route tidak pernah sempat
        // menghitung percobaan gagal. (Untuk referensi: kunci throttle inline
        // "throttle:X,1" untuk user login = user ID saja tanpa nama route,
        // lihat ThrottleRequests::resolveRequestSignature.)
        //
        // Berbeda dengan di atas: jalur AKTIVASI (POST /two-factor) aman dari
        // masalah urutan itu, karena saat secret belum tersimpan middleware '2fa'
        // justru MELEWATKAN request — jadi throttle di route tetap tercapai.
        RateLimiter::for('two-factor-setup', function (Request $request) {
            return Limit::perMinute(5)->by(
                '2fa-setup:'.$request->user()?->getAuthIdentifier()
            );
        });
    }
}
