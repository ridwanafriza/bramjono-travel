<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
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

        // cari user by email atau no HP
        $user = User::where('email', $credentials['login'])
            ->orWhere('phone', $credentials['login'])
            ->first();

        // "Ingat saya" butuh kolom remember_token; tabel ms_users dibuat manual
        // di phpMyAdmin jadi kolomnya bisa tidak ada -> jangan dipakai biar nggak error
        $remember = $request->boolean('remember') && $this->hasRememberTokenColumn();

        if (! $user || ! $this->attemptLogin($user->email, $credentials['password'], $remember)) {
            $message = 'Email / No. WhatsApp atau password salah.';

            // dipanggil dari halaman statis (public/login.html) lewat fetch
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()
                ->withErrors(['login' => $message])
                ->onlyInput('login');
        }

        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'user' => $this->userPayload(Auth::user()),
            ]);
        }

        return redirect()->intended($this->homePathFor(Auth::user()));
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
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'], // otomatis hash
            'role' => 'customer',
        ]);

        // langsung login setelah daftar
        Auth::login($user);
        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'user' => $this->userPayload($user),
            ]);
        }

        return redirect()->to($this->homePathFor($user));
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('login');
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
     * Simpan perubahan profil dari halaman profile.html.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:ms_users,email,'.$user->id],
            'phone' => ['required', 'string', 'regex:/^[0-9]{9,15}$/', 'unique:ms_users,phone,'.$user->id],
        ]);

        $user->update($data);

        return response()->json([
            'ok' => true,
            'user' => $this->userPayload($user->fresh()),
        ]);
    }

    /**
     * Riwayat pemesanan user login untuk halaman history.html.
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
     * Halaman tujuan setelah login sesuai role (halaman statis di public/).
     */
    private function homePathFor(?User $user): string
    {
        return match ($user?->role) {
            'superadmin' => 'superadmin.html',
            'administrator', 'admin' => 'admin.html',
            default => 'index.html',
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
}
