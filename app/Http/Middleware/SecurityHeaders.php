<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * KEAMANAN — security headers (audit Des 2026).
 *
 * Sebelum middleware ini aplikasi tidak mengirim satu pun header pelindung:
 * - X-Frame-Options      -> cegah situs lain menanam halaman ini di <iframe> (clickjacking)
 * - X-Content-Type-Options -> cegah browser menebak-nebak tipe file (MIME sniffing)
 * - Referrer-Policy      -> batasi bocoran URL saat user klik tautan keluar
 * - Permissions-Policy    -> matikan fitur browser berisiko (kamera, mikrofon, geolokasi)
 * - HSTS                 -> hanya saat https: paksa browser selalu pakai HTTPS (1 tahun)
 * - CSP frame-ancestors  -> lapis kedua anti-clickjacking selain X-Frame-Options
 *
 * CSP penuh (script/style) sengaja BELUM dipasang: view masih memakai inline
 * script/style sehingga perlu inventarisasi dulu supaya UI tidak rusak.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            'Content-Security-Policy' => "frame-ancestors 'self'",
        ];

        // HSTS hanya dikirim lewat https — header ini diabaikan browser pada
        // koneksi http biasa, jadi aman untuk localhost development.
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            // jangan menimpa header yang sudah diatur oleh software lain (mis. nginx)
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }
}
