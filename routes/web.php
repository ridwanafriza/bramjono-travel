<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// halaman depan = website statis (public/index.html)
Route::get('/', function () {
    return redirect('index.html');
});

// token CSRF buat form statis yang dikirim lewat fetch (public/js/app.js)
Route::get('api/csrf', function () {
    return response()->json(['token' => csrf_token()]);
});

// data user & riwayat pesanan untuk halaman statis (history/profile)
Route::get('me', [AuthController::class, 'me'])->name('me');
Route::get('api/bookings', [AuthController::class, 'bookings'])->name('bookings');

// guest = hanya untuk yang belum login
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.store');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->name('register.store');
});

// auth = wajib login dulu
Route::middleware('auth')->group(function () {
    Route::get('dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::put('me', [AuthController::class, 'updateProfile'])->name('me.update');
});
