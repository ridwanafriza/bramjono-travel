<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PragmaRX\Google2FALaravel\Support\Authenticator;

/**
 * Aktivasi / penonaktifan verifikasi dua faktor (2FA) untuk admin & superadmin.
 *
 * Alurnya sengaja dua tahap supaya secret tidak pernah tersimpan sebelum user
 * membuktikan bisa membacanya:
 *
 *  1. GET  /two-factor  -> secret baru dibuat dan disimpan di SESI (bukan DB).
 *                         Ditampilkan sebagai QR + kode manual.
 *  2. POST /two-factor  -> user mengetik kode 6 digit dari autentikatornya.
 *                         Kalau cocok, barulah secret dipindah ke kolom
 *                         ms_users.google2fa_secret dan 2FA aktif selamanya.
 *
 * Konsekuensinya: kalau user salah pindah/QR gagal discan, dia tinggal
 * muat ulang halaman untuk dapat secret baru — tidak ada secret "setengah
 * aktif" yang mengunci akun.
 *
 * Route-nya dijaga middleware "2fa" juga, jadi menonaktifkan 2FA tetap
 * butuh kode OTP — sesi yang dicuri tidak bisa mematikan 2FA begitu saja.
 */
class TwoFactorController extends Controller
{
    /**
     * Kunci sesi untuk secret yang belum diverifikasi.
     */
    private const PENDING_KEY = 'two_factor.pending_secret';

    /**
     * Halaman atur 2FA: QR code (belum aktif) atau status + tombol matikan.
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return view('auth.two-factor-setup', [
                'enabled' => true,
                'qrCode' => null,
                'manualKey' => null,
            ]);
        }

        $secret = $this->pendingSecret($request);

        return view('auth.two-factor-setup', [
            'enabled' => false,
            'qrCode' => $this->qrCodeFor($user->email, $secret),
            'manualKey' => $secret,
        ]);
    }

    /**
     * Terima kode 6 digit -> kunci secret ke database, 2FA resmi aktif.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return back()->with('error', 'Dua faktor sudah aktif. Matikan dulu kalau mau mengatur ulang.');
        }

        $data = $request->validate([
            'one_time_password' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'one_time_password.required' => 'Kode 6 digit wajib diisi.',
            'one_time_password.regex' => 'Kode harus 6 digit angka.',
        ]);

        $secret = $this->pendingSecret($request);

        if (! $secret || ! app('pragmarx.google2fa')->verifyKey($secret, $data['one_time_password'])) {
            throw ValidationException::withMessages([
                'one_time_password' => 'Kode tidak cocok. Ambil kode terbaru di aplikasi autentikator, lalu coba lagi.',
            ]);
        }

        // forceFill: google2fa_secret sengaja di luar $fillable (anti mass assignment)
        $user->forceFill(['google2fa_secret' => $secret])->save();

        $request->session()->forget(self::PENDING_KEY);

        // user baru saja membuktikan bisa membaca kode -> tandai sesi ini lolos OTP,
        // supaya redirect berikutnya tidak langsung diminta kode lagi
        app(Authenticator::class)->boot($request)->login();

        return redirect()->route('two-factor.show')
            ->with('success', 'Dua faktor berhasil diaktifkan. Simpan cadangan kode autentikatormu di tempat aman.');
    }

    /**
     * Matikan 2FA — butuh password lama sebagai lapis kedua selain OTP.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'password' => ['required', 'string'],
        ], [
            'password.required' => 'Password wajib diisi untuk mematikan dua faktor.',
        ]);

        if (! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'Password salah.',
            ]);
        }

        $user->forceFill(['google2fa_secret' => null])->save();

        // buang penanda "lolos OTP" di sesi biar tidak ada sisa status basi
        app(Authenticator::class)->boot($request)->logout();

        return redirect()->route('two-factor.show')
            ->with('success', 'Dua faktor sudah dimatikan.');
    }

    /**
     * Tujuan setelah kode OTP benar dikirim lewat halaman tantangan.
     *
     * Middleware RequireTwoFactor menyimpan URL yang diminta user sebelum
     * dihentikan; kalau tidak ada (mis. langsung dibuka lewat bookmark),
     * jatuh ke halaman panel sesuai role.
     */
    public function authenticate(Request $request): RedirectResponse
    {
        $intended = $request->session()->pull('two_factor.intended');

        if ($intended && $intended !== $request->fullUrl()) {
            return redirect()->to($intended);
        }

        return redirect()->to($this->homeFor($request->user()));
    }

    /**
     * Ambil (atau buat) secret yang belum diverifikasi — selalu dari sesi.
     */
    private function pendingSecret(Request $request): string
    {
        $secret = $request->session()->get(self::PENDING_KEY);

        if (! filled($secret)) {
            $secret = app('pragmarx.google2fa')->generateSecretKey();
            $request->session()->put(self::PENDING_KEY, $secret);
        }

        return $secret;
    }

    /**
     * SVG QR code untuk aplikasi autentikator. Kalau generator QR bermasalah
     * (mis. library QR tidak terpasang), kembalikan null — halaman tetap
     * menampilkan kode manual, jadi aktivasi tidak pernah gagal total.
     */
    private function qrCodeFor(string $holder, string $secret): ?string
    {
        try {
            return app('pragmarx.google2fa')->getQRCodeInline(
                (string) config('app.name'),
                $holder,
                $secret,
                220
            );
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Halaman tujuan setelah OTP sesuai role (sama dengan redirectUsersTo).
     */
    private function homeFor(?object $user): string
    {
        return match ($user?->role) {
            'superadmin' => '/superadmin',
            'administrator', 'admin' => '/admin/profile',
            default => '/dashboard',
        };
    }
}
