<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\RequireTwoFactor;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // alias middleware role -> dipakai: Route::middleware('role:superadmin')
        $middleware->alias([
            'role' => EnsureUserHasRole::class,

            // KEAMANAN: verifikasi dua faktor (pragmarx/google2fa-laravel).
            // Custom, bukan middleware bawaan paket, karena versi ini juga
            // menyimpan halaman yang diminta user supaya setelah OTP benar
            // dia kembali ke situ, bukan melompat ke beranda.
            // Dipasang di group auth routes/web.php (logout dikecualikan).
            '2fa' => RequireTwoFactor::class,
        ]);

        // ===== KEAMANAN (audit Des 2026) =====
        // AuthenticateSession: bandingkan hash password di sesi dengan hash
        // terbaru di database pada TIAP request. Kalau password diganti
        // (oleh user sendiri, reset superadmin, atau admin), sesi lain di
        // perangkat/laptop berikutnya otomatis logout pada request berikutnya.
        // Sesi lama yang dibuat sebelum middleware ini aktif tidak langsung
        // dibuang — hash sesinya diisi saat request pertama (migrasi mulus).
        $middleware->web(append: [
            AuthenticateSession::class,
        ]);

        // SecurityHeaders dipasang GLOBAL, bukan hanya di group web.
        // Dengan begitu header tetap terkirim pada respons yang berhenti
        // sebelum/tanpa group web — mis. 404 (route tidak ada) dan 419
        // (token CSRF salah). Kalau hanya di group web, middleware CSRF
        // menghentikan pipeline lebih dulu sehingga SecurityHeaders tidak
        // pernah sempat menempelkan header.
        $middleware->prepend(SecurityHeaders::class);

        // user sudah login tapi buka /login atau /register -> kembalikan ke halamannya
        $middleware->redirectUsersTo(function ($request) {
            $user = $request->user();

            return match ($user?->role) {
                'superadmin' => '/superadmin',
                'administrator', 'admin' => '/admin/profile',
                default => '/dashboard',
            };
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
