<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
use App\Support\PasswordPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // ===== Throttle PER-AKUN (audit keamanan Des 2026) =====
        // Route throttle:10,1 di routes/web.php hanya membatasi per IP —
        // penyerang dengan banyak IP/VPN tetap bisa menebak satu akun tanpa
        // batas. Ini lapis kedua:5 kegagalan per akun -> kena jeda10 menit.
        $loginKey = 'login:'.Str::lower($credentials['login']);

        if (RateLimiter::tooManyAttempts($loginKey, 5)) {
            $seconds = RateLimiter::availableIn($loginKey);
            $message = 'Terlalu banyak percobaan gagal. Coba lagi dalam '.$seconds.' detik.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 429);
            }

            return back()
                ->withErrors(['login' => $message])
                ->onlyInput('login');
        }

        // cari user by email atau no HP
        $user = User::where('email', $credentials['login'])
            ->orWhere('phone', $credentials['login'])
            ->first();

        // "Ingat saya" butuh kolom remember_token; tabel ms_users dibuat manual
        // di phpMyAdmin jadi kolomnya bisa tidak ada -> jangan dipakai biar nggak error
        $remember = $request->boolean('remember') && $this->hasRememberTokenColumn();

        // KEAMANAN: samakan waktu respons "akun tidak ada" dengan "password
        // salah" — kalau akun tidak ditemukan, tetap lakukan satu kali
        // Hash::check terhadap hash tetap supaya biaya bcrypt-nya sama
        // (anti user-enumeration lewat selisih waktu respons).
        $loginOk = $user
            ? $this->attemptLogin($user->email, $credentials['password'], $remember)
            : Hash::check($credentials['password'], $this->dummyPasswordHash());

        if (! $loginOk) {
            // catat kegagalan (kedaluwarsa600 detik) — hit juga saat akun tidak
            // ada supaya penyerang tidak bisa membedakan "akun ada/tidak ada"
            RateLimiter::hit($loginKey, 600);

            $message = 'Email / No. WhatsApp atau password salah.';

            // dipanggil dari halaman statis (public/login.html) lewat fetch
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()
                ->withErrors(['login' => $message])
                ->onlyInput('login');
        }

        // login sukses -> hapus catatan gagal untuk akun ini
        RateLimiter::clear($loginKey);

        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'user' => $this->userPayload(Auth::user()),
            ]);
        }

        // redirect ke halaman tujuan + toast sukses (partials/toast)
        $target = session()->pull('url.intended') ?: $this->homePathFor(Auth::user());

        return redirect()->to($target)
            ->with('success', 'Berhasil masuk! Selamat datang kembali.');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:ms_users,email'],
            'phone' => ['required', 'string', 'regex:/^[0-9]{9,15}$/', 'unique:ms_users,phone'],
            'password' => ['required', 'string', 'confirmed', PasswordPolicy::rule()],
        ], PasswordPolicy::messages());

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'], // otomatis hash
            // 'role' tidak diisi: sengaja di luar $fillable, kolom ms_users.role
            // punya DEFAULT 'customer' di database (lihat migration & SQL manual)
        ]);

        // Registrasi TIDAK langsung login: user diarahkan ke dashboard dalam
        // status belum login, lalu tekan tombol Masuk -> isi kredensial -> baru
        // masuk ke dashboard katalog travel.
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'user' => $this->userPayload($user),
                'redirect' => $this->homePathFor($user),
            ]);
        }

        return redirect()->route('dashboard')
            ->with('success', 'Pendaftaran berhasil! Silakan masuk dengan akun kamu.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Kirim tautan reset password ke email user (broker bawaan Laravel).
     */
    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [], ['email' => 'Email']);

        if (! $this->hasPasswordResetTable()) {
            return back()
                ->withErrors(['email' => 'Fitur reset password belum aktif. Tabel password_reset_tokens belum dibuat di database.'])
                ->onlyInput('email');
        }

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', 'Tautan reset password sudah dikirim ke email kamu. Cek inbox (atau folder spam).');
        }

        return back()
            ->withErrors(['email' => __($status)])
            ->onlyInput('email');
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    /**
     * Simpan password baru dari tautan reset.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordPolicy::rule()],
        ], PasswordPolicy::messages(), [
            'email' => 'Email',
            'password' => 'Password',
            'password_confirmation' => 'Konfirmasi password',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('success', 'Password berhasil diganti! Silakan masuk dengan password baru.');
        }

        return back()
            ->withErrors(['email' => __($status)])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('login')
            ->with('info', 'Kamu sudah keluar. Sampai jumpa!');
    }

    /**
     * Status login + data user untuk halaman statis (public/*.html).
     */
    public function me(): JsonResponse
    {
        $user = Auth::user();

        return response()->json([
            'authenticated' => (bool) $user,
            'user' => $user ? $this->userPayload($user) : null,
        ]);
    }

    /**
     * Riwayat pemesanan user login (dipakai halaman /pesanan versi Blade).
     */
    public function bookings(): JsonResponse
    {
        $user = Auth::user();

        if (! $user) {
            return response()->json([
                'authenticated' => false,
                'bookings' => [],
            ]);
        }

        try {
            $bookings = Booking::where('user_id', $user->id)
                ->with('schedule.package')
                ->latest()
                ->get()
                ->map(function (Booking $booking) {
                    $schedule = $booking->schedule;
                    $package = $schedule?->package;

                    return [
                        'kode' => 'BRM-'.str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT),
                        'paket' => $package?->nama_paket ?? 'Paket Wisata',
                        'tanggal' => $schedule?->tanggal_berangkat?->format('d M Y') ?? $booking->created_at?->format('d M Y'),
                        'jumlah_peserta' => (int) $booking->jumlah_peserta,
                        'total_harga' => (float) $booking->total_harga,
                        'status_booking' => $booking->status_booking,
                        'catatan_tambahan' => $booking->catatan_tambahan,
                        'alasan_penolakan' => $booking->alasan_penolakan,
                    ];
                })
                ->values();
        } catch (\Throwable $e) {
            // tabel belum ada / koneksi bermasalah -> riwayat kosong
            $bookings = collect();
        }

        return response()->json([
            'authenticated' => true,
            'bookings' => $bookings,
        ]);
    }

    private function userPayload(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
        ];
    }

    /**
     * Halaman tujuan setelah login sesuai role:
     * superadmin -> /superadmin, admin -> /admin/profile, customer -> beranda (/).
     * Tujuan awal (url.intended) tetap didahulukan.
     */
    private function homePathFor(?User $user): string
    {
        return match ($user?->role) {
            'superadmin' => '/superadmin',
            'administrator', 'admin' => '/admin/profile',
            default => '/',
        };
    }

    /**
     * Cek kolom remember_token di ms_users (tabel dibuat manual, bisa beda).
     */
    private function hasRememberTokenColumn(): bool
    {
        static $hasColumn = null;

        if ($hasColumn === null) {
            try {
                $hasColumn = Schema::hasColumn('ms_users', 'remember_token');
            } catch (\Throwable $e) {
                $hasColumn = false;
            }
        }

        return $hasColumn;
    }

    /**
     * Cek tabel password_reset_tokens (wajib buat fitur lupa password).
     */
    private function hasPasswordResetTable(): bool
    {
        try {
            return Schema::hasTable('password_reset_tokens');
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Auth::attempt yang aman: kalau remember bikin error (kolom bermasalah),
     * coba ulang tanpa remember supaya login tetap jalan.
     */
    private function attemptLogin(string $email, string $password, bool $remember): bool
    {
        try {
            return Auth::attempt(['email' => $email, 'password' => $password], $remember);
        } catch (\Throwable $e) {
            if (! $remember) {
                throw $e;
            }

            return Auth::attempt(['email' => $email, 'password' => $password], false);
        }
    }

    /**
     * Hash tetap untuk Hash::check "bohong" saat akun tidak ada (lihat login()).
     *
     * Dibuat lewat Hash::make (bukan hash hardcoded) supaya cost/round bcrypt
     * selalu persis sama dengan hash user sungguhan — kalau beda round, durasi
     * check-nya beda dan celah timing-nya balik lagi. Dihitung sekali lalu
     * disimpan (bcrypt make ≈ bcrypt check dalam biaya waktu).
     */
    private function dummyPasswordHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make('bramjono-timing-equalizer');
    }
}
