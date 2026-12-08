<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as IlluminateResponse;
use Illuminate\Support\Facades\RateLimiter;
use PragmaRX\Google2FALaravel\Support\Authenticator;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gerbang verifikasi dua faktor (2FA) berbasis pragmarx/google2fa-laravel.
 *
 * Dipasang sebagai alias "2fa" di bootstrap/app.php, lalu ditempel ke route
 * panel admin & superadmin di routes/web.php.
 *
 * Perilaku:
 * - user BELUM mengaktifkan 2FA (kolom google2fa_secret NULL) -> dilewat.
 *   Jadi 2FA di aplikasi ini opt-in: tidak ada yang tiba-tiba terkunci.
 * - user SUDAH aktif tapi sesi ini belum membuktikan kode -> request
 *   dihentikan, diganti halaman minta kode 6 digit (config google2fa.view).
 * - kode benar -> sesi ditandai lolos, request asli jalan lagi.
 *
 * Throttle kode ada DI SINI, bukan sebagai "throttle:..." di route: urutan
 * middleware route ini auth -> 2fa -> role -> throttle, jadi kalau kode salah
 * pipeline berhenti di '2fa' dan throttle route tidak pernah sempat menghitung
 * (percobaan gagal jadi tak terbatas). Kode cuma 6 digit = 1 juta kemungkinan,
 * jadi tanpa batas ini bisa ditebak brute force selama sesi masih hidup.
 *
 * Cache rate limiter hanya disentuh saat request memang membawa kode OTP,
 * jadi halaman biasa tidak menambah baca/tulis cache sama sekali.
 */
class RequireTwoFactor
{
    /**
     * Percobaan kode per menit per akun.
     */
    private const MAX_ATTEMPTS = 5;

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $authenticator = app(Authenticator::class)->boot($request);

        // GET biasa / halaman tanpa field kode -> lewati jalur throttle.
        $submitted = $request->has('one_time_password');
        $throttleKey = $submitted ? 'two-factor:'.$request->user()?->getAuthIdentifier() : null;

        // Cek throttle SEBELUM verifikasi: kalau terkunci, kode yang sebenarnya
        // benar pun tidak diterima sampai jeda lewat — itu inti lockout-nya.
        if ($throttleKey !== null && RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            return $this->throttledResponse($throttleKey);
        }

        if ($authenticator->isAuthenticated()) {
            // berhasil membuktikan kode (atau sesi masih valid) -> reset hitungan
            if ($throttleKey !== null) {
                RateLimiter::clear($throttleKey);
            }

            return $next($request);
        }

        // kode salah / kosong: catat percobaan
        if ($throttleKey !== null) {
            RateLimiter::hit($throttleKey, 60);
        }

        // endpoint JSON tanpa kode (mis. /me, /api/bookings): paket asli akan
        // menjawab 200 + pesan error untuk GET, yang membingungkan pemanggil.
        // Jawab 401 saja — tidak ada yang bisa dieksekusi tanpa OTP.
        if ($throttleKey === null && $request->expectsJson()) {
            return response()->json([
                'message' => 'Verifikasi dua faktor belum selesai. Masukkan kode 6 digit dari aplikasi autentikator.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        // GET = user sedang membuka halaman (bukan submit kode) -> catat
        // tujuannya. POST & JSON sengaja tidak dicatat: yang dicatat hanya
        // halaman yang benar-benar ingin dibuka, bukan endpoint verifikasi.
        if ($request->isMethod('get') && ! $request->expectsJson()) {
            $request->session()->put('two_factor.intended', $request->fullUrl());
        }

        return $authenticator->makeRequestOneTimePasswordResponse();
    }

    /**
     * Halaman tantangan dengan pesan sisa waktu tunggu (status 429).
     *
     * Sengaja memakai view yang sama dengan penolakan OTP biasa supaya
     * penyerang tidak bisa membedakan "kode salah" dari "terlalu banyak
     * percobaan" hanya dari tampilan halaman.
     */
    private function throttledResponse(string $throttleKey): IlluminateResponse
    {
        $seconds = RateLimiter::availableIn($throttleKey);

        return new IlluminateResponse(
            view((string) config('google2fa.view'))->withErrors([
                'message' => 'Terlalu banyak percobaan. Tunggu '
                    .$seconds
                    .' detik, lalu coba lagi.',
            ]),
            Response::HTTP_TOO_MANY_REQUESTS
        );
    }
}
