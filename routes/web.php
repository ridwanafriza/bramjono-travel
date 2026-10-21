<?php

use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Superadmin\DashboardController as SuperadminDashboardController;
use App\Http\Controllers\Superadmin\ProfileController as SuperadminProfileController;
use App\Http\Controllers\Superadmin\UserManagementController;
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

    // halaman profil (pengganti public/profile.html yang statis)
    Route::get('profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// panel superadmin — role:superadmin = hanya role superadmin yang boleh masuk
Route::middleware(['auth', 'role:superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/', [SuperadminDashboardController::class, 'show'])->name('dashboard');
    Route::get('profile', [SuperadminProfileController::class, 'show'])->name('profile.show');
    Route::put('profile', [SuperadminProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [SuperadminProfileController::class, 'updatePassword'])->name('profile.password');

    // kelola pengguna (fase 4) — tanpa 'show', semua route pakai prefix & name superadmin.*
    Route::get('users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('users/create', [UserManagementController::class, 'create'])->name('users.create');
    Route::post('users', [UserManagementController::class, 'store'])->name('users.store');
    Route::get('users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
    Route::put('users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::delete('users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
});

// panel admin (administrator/staf) — profil saja, TANPA kelola pengguna.
// prefix 'administrator' (bukan 'admin') karena 'admin' sudah dipakai Filament (/admin).
Route::middleware(['auth', 'role:administrator'])->prefix('administrator')->name('admin.')->group(function () {
    Route::get('profile', [AdminProfileController::class, 'show'])->name('profile.show');
    Route::put('profile', [AdminProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');
});
