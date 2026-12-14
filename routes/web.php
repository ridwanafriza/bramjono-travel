<?php

use App\Http\Controllers\Admin\AboutController as AdminAboutController;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\PackageController as AdminPackageController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
// ===== FITUR LAPORAN NONAKTIF (permintaan client, Des 2026) — JANGAN DIHAPUS =====
// Kode laporan dimatikan dengan mengomentari baris ini + 3 route di bawah,
// link "Laporan" di partials/admin-sidebar.blade.php, serta test terkait.
// Controller (Admin\ReportController) dan view resources/views/admin/reports/*
// dibiarkan UTUH — tanpa route mereka tidak akan pernah dieksekusi.
// Cara mengaktifkan lagi: hapus tanda "// " pada baris-baris yang dikomentari.
// use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\VehicleController as AdminVehicleController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CustomRequestController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Superadmin\DashboardController as SuperadminDashboardController;
use App\Http\Controllers\Superadmin\ProfileController as SuperadminProfileController;
use App\Http\Controllers\Superadmin\UserManagementController;
// ===== FITUR 2FA DINONAKTIFKAN (permintaan tim, Des 2026) — JANGAN DIHAPUS =====
// Alasan: dianggap over-engineered untuk skala sistem ini.
// Dimatikan dengan mengomentari: baris use di bawah, seluruh blok route
// /two-factor, atribut ->middleware('2fa') pada group route, kartu
// "Verifikasi Dua Faktor" di 2 view profil, dan tests/Feature/TwoFactorTest.php.
// File yang dibiarkan UTUH: app/Http/Middleware/RequireTwoFactor.php,
// app/Http/Controllers/TwoFactorController.php, config/google2fa.php,
// resources/views/auth/two-factor-*.blade.php, partials/two-factor-card.blade.php,
// migration kolom ms_users.google2fa_secret, rate limiter 'two-factor-setup'.
// Cara mengaktifkan lagi: hapus tanda "// " pada baris-baris yang dikomentari.
// use App\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

// halaman depan - katalog paket travel
Route::get('/', [PackageController::class, 'home'])->name('home');
Route::get('/paket', [PackageController::class, 'index'])->name('packages.index');

// halaman publik About & Galeri — konten diambil dari database
Route::get('tentang', [PageController::class, 'about'])->name('about');
Route::get('galeri', [PageController::class, 'gallery'])->name('gallery');

// URL lama *.html diarahkan permanen supaya bookmark/link lama tidak 404
Route::permanentRedirect('about.html', '/tentang');
Route::permanentRedirect('gallery.html', '/galeri');
Route::permanentRedirect('booking.html', '/paket');
Route::permanentRedirect('history.html', '/pesanan');
Route::permanentRedirect('rental.html', '/carter');
Route::permanentRedirect('admin-bookings.html', '/admin/bookings');
Route::get('/paket/{travelPackage}', [PackageController::class, 'show'])->name('packages.show');
Route::get('/open-trip', [PackageController::class, 'openTrip'])->name('packages.open-trip');
Route::get('/paket-travel', [PackageController::class, 'paketTravel'])->name('packages.paket-travel');
Route::get('/custom-travel', [PackageController::class, 'customTravel'])->name('packages.custom-travel');
Route::get('/custom-trip', [PackageController::class, 'customTrip'])->name('packages.custom-trip');
Route::get('/carter', [PackageController::class, 'carter'])->name('packages.carter');

// token CSRF buat form statis yang dikirim lewat fetch (public/js/app.js)
Route::get('api/csrf', function () {
    return response()->json(['token' => csrf_token()]);
});

// data user & riwayat pesanan untuk halaman statis (history/profile)
// (2FA dinonaktifkan — endpoint ini dulu juga memakai ->middleware('2fa'))
Route::get('me', [AuthController::class, 'me'])->name('me');
Route::get('api/bookings', [AuthController::class, 'bookings'])->name('bookings');

// guest = hanya untuk yang belum login
// throttle = batasi percobaan biar tidak bisa ditebak password secara membabi buta
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.store');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.store');

    // ===== LUPA/RESET PASSWORD NONAKTIF (audit keamanan, Des 2026) — JANGAN DIHAPUS =====
    // Alasan: konfigurasi email masih MAIL_MAILER=log, jadi tautan reset
    // (token pengambilalihan akun) justru tertulis di storage/logs/laravel.log.
    // Reset password sekarang dilakukan superadmin lewat menu Pengguna.
    // Cara mengaktifkan lagi: pasang SMTP nyata di .env, lalu hapus "// " di
    // 4 baris route di bawah + link "Lupa password?" di auth/login.blade.php.
    // Route::get('forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    // Route::post('forgot-password', [AuthController::class, 'sendResetLink'])
    //     ->middleware('throttle:3,1')
    //     ->name('password.email');
    // Route::get('reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    // Route::post('reset-password', [AuthController::class, 'resetPassword'])
    //     ->middleware('throttle:3,1')
    //     ->name('password.update');
});

// dashboard customer — sengaja TANPA middleware auth: setelah registrasi user
// diarahkan ke sini dalam status belum login (versi guest menampilkan tombol
// Masuk), lalu login manual lewat halaman login.
Route::get('dashboard', function () {
    return view('dashboard');
})->name('dashboard');

// auth = wajib login dulu
// (middleware '2fa' DINONAKTIFKAN — lihat catatan di awal file ini)
Route::middleware(['auth'])->group(function () {
    // Catatan saat 2FA masih aktif: logout sengaja dikecualikan dari '2fa'
    // supaya user yang terkunci di halaman kode tetap bisa keluar.
    // Kalau 2FA diaktifkan lagi, tambahkan ->withoutMiddleware('2fa') di sini.
    Route::post('logout', [AuthController::class, 'logout'])
        ->name('logout');

    // ===== VERIFIKASI DUA FAKTOR (2FA) — NONAKTIF (Des 2026), JANGAN DIHAPUS =====
    // Cara mengaktifkan lagi: hapus "// " pada baris use TwoFactorController di
    // atas file, lalu hapus "// " pada 4 baris route + pembungkusnya di bawah.
    // Route::middleware('role:administrator,superadmin')->group(function () {
    //     // halaman atur: QR code (belum aktif) atau status + tombol matikan
    //     Route::get('two-factor', [TwoFactorController::class, 'show'])->name('two-factor.show');
    //     // throttle khusus setup; kunci OTP 6 digit dibatasi di middleware
    //     // RequireTwoFactor (bukan di route) agar percobaan gagal tak terbatas.
    //     Route::post('two-factor', [TwoFactorController::class, 'store'])
    //         ->middleware('throttle:two-factor-setup')
    //         ->name('two-factor.store');
    //     Route::delete('two-factor', [TwoFactorController::class, 'destroy'])->name('two-factor.destroy');
    //     // tujuan form halaman tantangan; validasi kodenya di middleware '2fa'
    //     Route::post('two-factor/authenticate', [TwoFactorController::class, 'authenticate'])
    //         ->name('two-factor.authenticate');
    // });

    // halaman profil (pengganti public/profile.html yang statis)
    Route::get('profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:password-change')->name('profile.password');

    // booking pemesanan (customer)
    Route::get('booking/{travelPackage}', [BookingController::class, 'create'])->name('booking.create');
    // throttle: batasi unggah bukti transfer per menit (anti spam penuhi disk)
    Route::post('booking', [BookingController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('booking.store');
    Route::get('pesanan', [BookingController::class, 'history'])->name('booking.history');

    // pembatalan hanya admin/superadmin — route batal customer sudah dihapus
    // (lihat admin.bookings.batal di group admin)

    // bukti transfer DP — file privat, dibuka lewat route ber-otorisasi
    Route::get('pesanan/{booking}/bukti', [BookingController::class, 'proof'])
        ->name('booking.proof');

    // tombol "Konfirmasi via WhatsApp" — catat whatsapp_sent_at lalu buka wa.me
    Route::get('pesanan/{booking}/whatsapp', [BookingController::class, 'whatsapp'])
        ->name('booking.whatsapp');
    // pelunasan sisa DP (fitur DP) — tampilkan form + simpan bukti transfer
    Route::get('pesanan/{booking}/pelunasan', [BookingController::class, 'payRemaining'])
        ->name('booking.payRemaining');
    Route::post('pesanan/{booking}/pelunasan', [BookingController::class, 'storePaymentRemaining'])
        ->middleware('throttle:10,1')
        ->name('booking.payRemaining.store');
    // bukti pelunasan — file privat, dibuka lewat route ber-otorisasi
    Route::get('pesanan/{booking}/pelunasan/{pelunasan}/bukti', [BookingController::class, 'proofPelunasan'])
        ->name('booking.pelunasan.proof');

    // cetak Invoice / E-Ticket PDF (poin #6) — milik sendiri atau admin
    Route::get('pesanan/{booking}/invoice', [InvoiceController::class, 'show'])
        ->name('booking.invoice');

    // notifikasi in-app (bell) — daftar + tandai sudah dibaca
    Route::get('notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::put('notifikasi/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');
    Route::put('notifikasi/{notification}', [NotificationController::class, 'markRead'])->name('notifications.read');

    // permintaan Custom Trip / Carter (halaman /custom-travel) — wajib login
    Route::post('custom-travel', [CustomRequestController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('custom.store');
});

// panel superadmin — role:superadmin = hanya role superadmin yang boleh masuk
// ('2fa' dinonaktifkan — lihat catatan di awal file ini)
Route::middleware(['auth', 'role:superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/', [SuperadminDashboardController::class, 'show'])->name('dashboard');
    Route::get('profile', [SuperadminProfileController::class, 'show'])->name('profile.show');
    Route::put('profile', [SuperadminProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [SuperadminProfileController::class, 'updatePassword'])->middleware('throttle:password-change')->name('profile.password');

    // kelola pengguna (fase 4) — tanpa 'show', semua route pakai prefix & name superadmin.*
    Route::get('users', [UserManagementController::class, 'index'])->name('users.index');
    Route::get('users/create', [UserManagementController::class, 'create'])->name('users.create');
    Route::post('users', [UserManagementController::class, 'store'])->name('users.store');
    // diletakkan setelah users/create supaya "create" tidak tertangkap {user}
    Route::get('users/{user}', [UserManagementController::class, 'show'])->name('users.show');
    Route::get('users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
    Route::put('users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::delete('users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
});

// panel admin — profil + CRUD paket & jadwal
// role:administrator,superadmin = FR07 jadwal (dan katalog) boleh diakses kedua role
// ('2fa' dinonaktifkan — lihat catatan di awal file ini)
Route::middleware(['auth', 'role:administrator,superadmin'])->prefix('admin')->name('admin.')->group(function () {
    // dashboard ringkasan semua modul (ditempatkan sebelum resource biar tidak tertangkap)
    Route::get('/', [AdminDashboardController::class, 'show'])->name('dashboard');
    Route::get('profile', [AdminProfileController::class, 'show'])->name('profile.show');
    Route::put('profile', [AdminProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [AdminProfileController::class, 'updatePassword'])->middleware('throttle:password-change')->name('profile.password');

    // CRUD Katalog Paket Travel
    Route::resource('packages', AdminPackageController::class)->names('packages');

    // CRUD konten halaman About & Galeri TIDAK ada di sini — dipindah ke
    // grup role:superadmin tepat setelah blok ini, karena hanya superadmin
    // yang boleh mengubah konten website.

    // CRUD Data Jadwal Trip (FR07)
    Route::resource('schedules', AdminScheduleController::class)->names('schedules');

    // Ubah status permintaan Custom Trip / Carter (tampil di halaman Jadwal)
    Route::put('custom-requests/{customRequest}/status', [AdminScheduleController::class, 'updateCustomStatus'])
        ->name('custom-requests.status');

    // Modul Kendaraan — data mandiri di tabel ms_vehicles
    Route::get('vehicles', [AdminVehicleController::class, 'index'])->name('vehicles.index');
    Route::get('vehicles/{vehicle}', [AdminVehicleController::class, 'show'])->name('vehicles.show');
    Route::post('vehicles', [AdminVehicleController::class, 'store'])->name('vehicles.store');
    Route::put('vehicles/{vehicle}', [AdminVehicleController::class, 'update'])->name('vehicles.update');
    Route::delete('vehicles/{vehicle}', [AdminVehicleController::class, 'destroy'])->name('vehicles.destroy');

    // Manajemen Pemesanan (Admin & Superadmin)
    Route::get('bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
    Route::get('bookings/{booking}/detail', [AdminBookingController::class, 'detail'])->name('bookings.detail');
    Route::put('bookings/{booking}/verify', [AdminBookingController::class, 'verify'])->name('bookings.verify');
    Route::put('bookings/{booking}/reject', [AdminBookingController::class, 'reject'])->name('bookings.reject');
    // pembatalan hanya admin/superadmin (revisi: route booking.cancel customer dihapus)
    Route::put('bookings/{booking}/batal', [AdminBookingController::class, 'cancel'])->name('bookings.batal');

    // Tandai selesai manual (di samping auto-complete harian setelah tanggal pulang)
    Route::put('bookings/{booking}/selesai', [AdminBookingController::class, 'markSelesai'])->name('bookings.selesai');

    // Verifikasi bukti pelunasan sisa DP (fitur DP)
    Route::put('pelunasan/{pelunasan}/verify', [AdminBookingController::class, 'verifyPelunasan'])
        ->name('pelunasan.verify');
    Route::put('pelunasan/{pelunasan}/reject', [AdminBookingController::class, 'rejectPelunasan'])
        ->name('pelunasan.reject');

    // Laporan pemesanan + ekspor PDF (dompdf) / CSV-Excel (poin #6)
    // NONAKTIF — fitur laporan belum dipakai client (kode disimpan, jangan dihapus):
    // Route::get('reports', [AdminReportController::class, 'index'])->name('reports.index');
    // Route::get('reports/pdf', [AdminReportController::class, 'pdf'])->name('reports.pdf');
    // Route::get('reports/csv', [AdminReportController::class, 'csv'])->name('reports.csv');
});

// Konten website (About & Galeri) — HANYA superadmin yang boleh mengubah.
// Sengaja memakai prefix & name `admin.` yang sama supaya URL (/admin/about,
// /admin/gallery) dan nama route (admin.about.*, admin.gallery.*) tidak
// berubah; yang berubah hanya rule role-nya: administrator kini mendapat 403.
// '2fa' ikut dipasang supaya konsisten dengan seluruh route panel lainnya —
// KINI DINONAKTIFKAN, sama seperti group route panel lainnya.
Route::middleware(['auth', 'role:superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('about', AdminAboutController::class)
        ->names('about')
        ->except(['show']);

    Route::resource('gallery', AdminGalleryController::class)
        ->names('gallery')
        ->only(['index', 'store', 'update', 'destroy']);
});
