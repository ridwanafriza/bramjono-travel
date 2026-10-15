<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// halaman depan: kalau udah login langsung ke dashboard, kalau belum ke login
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// guest = hanya untuk yang BELUM login. Kalau udah login, akses /login bakal di-dias redirect ke dashboard
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.store');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->name('register.store');
});

// auth = wajib login dulu. Belum login? Langsung dilempar ke /login
Route::middleware('auth')->group(function () {
    Route::get('dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
});
