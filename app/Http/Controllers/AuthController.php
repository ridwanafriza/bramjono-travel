<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    // cuma nampilin halaman login, ga ada proses apa-apa
    public function showLogin(): View
    {
        return view('auth.login');
    }

    // proses login: cek email/no WA + password ke database
    public function login(Request $request)
    {
        // validasi dulu, kalau kosong langsung ditolak
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // cari user by email ATAU no HP (user bebas pilih salah satu)
        $user = User::where('email', $credentials['login'])
            ->orWhere('phone', $credentials['login'])
            ->first();

        // kalau user ga ada / password salah, lempar balik ke form + kasih pesan error
        if (! $user || ! Auth::attempt(['email' => $user->email, 'password' => $credentials['password']], $request->boolean('remember'))) {
            return back()
                ->withErrors(['login' => 'Email / No. WhatsApp atau password salah.'])
                ->onlyInput('login');
        }

        // regenerate session biar ga kena session fixation (keamanan)
        $request->session()->regenerate();

        // redirect ke halaman yang tadi mau dibuka, kalau ga ada ya ke dashboard
        return redirect()->intended(route('dashboard'));
    }

    // cuma nampilin halaman register
    public function showRegister(): View
    {
        return view('auth.register');
    }

    // proses register: simpan user baru + langsung auto login
    public function register(Request $request)
    {
        // validasi semua field, email & phone ga boleh duplikat
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:ms_users,email'],
            'phone' => ['required', 'string', 'regex:/^[0-9]{9,15}$/', 'unique:ms_users,phone'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        // password otomatis di-hash sama model (lihat casts di User.php)
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role' => 'customer', // semua yang daftar dari web = customer
        ]);

        // langsung login setelah daftar, jadi user ga perlu login ulang
        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    // proses logout: hapus session, user dilempar ke halaman login
    public function logout(Request $request)
    {
        Auth::logout();

        // invalidate = session lama dibuang total, regenerateToken = bikin token CSRF baru
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
