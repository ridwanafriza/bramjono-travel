# AUTH.md — Tutorial Lengkap Fitur Login & Register

> Dokumen ini jelasin **semua yang terjadi** di fitur login & register,
> dari nol, buat temen yang belum pernah pegang Laravel.
> Baca berurutan dari bagian 1 ke bawah.

---

## 1. Fitur ini ngapain aja?

Singkatnya:
1. User **daftar** (register) → data (nama, email, no HP, password) disimpan ke tabel `ms_users`
2. User **masuk** (login) → server cek email/no HP + password ke database
3. Kalau benar → user dianggap "login" (ada session) → boleh akses halaman dashboard
4. User bisa **logout** → session dihapus, balik ke halaman login

**MVP yang sudah jalan:**
- Register → data masuk DB, lalu diarahkan ke halaman depan untuk login manual
- Login pakai email ATAU no. WhatsApp
- Logout
- Halaman dashboard (placeholder, nanti diisi fitur lain)
- Validasi form (kosong, duplikat, password kurang panjang, dll)
- **Toast notifikasi** sukses/gagal (login, register, logout, reset password)
- **Loading state** di tombol submit (mencegah double-click)
- **Konfirmasi password** saat register & reset password
- **Lupa/reset password** via email (broker bawaan Laravel)
- **Rate limiting** di route login/register/forgot-password (anti brute-force)
- **Bahasa Indonesia** untuk semua pesan validasi (`APP_LOCALE=id`)

---

## 2. Alur Besar (dari klik sampai database)

```
[User buka /register]
        ↓
routes/web.php  →  "oh, GET /register → AuthController@showRegister"
        ↓
AuthController@showRegister  →  return view('auth.register')
        ↓
resources/views/auth/register.blade.php  →  tampil form HTML
        ↓
[User isi form, klik "Daftar"]
        ↓
routes/web.php  →  "POST /register → AuthController@register"
        ↓
AuthController@register:
   1. validate()      — cek input (kosong? email duplikat? password < 8?)
   2. User::create()  — INSERT INTO ms_users ...
   3. redirect()      — pindah ke / (halaman depan, masih GUEST — tidak auto-login)
        ↓
resources/views/packages/home.blade.php  →  navbar tampilkan tombol "Masuk"
        ↓
[User tekan "Masuk", isi kredensial, login]  →  baru dianggap login
```

Login & logout alurnya mirip, cuma beda di proses controller-nya.

---

## 3. Penjelasan Tiap File

### 3.1. Model — `app/Models/User.php`

Model ini "jembatan" antara kode PHP dan tabel `ms_users` di MySQL.

```php
protected $table = 'ms_users';        // nama tabel di database

protected $fillable = [               // kolom yang boleh diisi dari form
    'name', 'email', 'phone', 'password', 'role',
];

protected $hidden = [                 // kolom yang TIDAK boleh muncul di response
    'password', 'remember_token',     // (biar password ga bocor)
];

protected function casts(): array
{
    return [
        'password' => 'hashed',       // OTOMATIS hash password waktu disimpan
    ];
}
```

**Yang perlu diingat:**
- `casts: password => hashed` → kita cukup tulis plain password, Laravel yang hash.
  Hasilnya di DB: `$2y$10$...` (bukan `password123`).
- `$hidden` → kalau user di-return sebagai JSON, field password tidak ikut.
- `$fillable` → kolom ini "gerbang" keamanan. Kolom yang tidak ada di sini
  tidak akan bisa diisi lewat `Model::create()`, meskipun attacker coba manipulasi form.

---

### 3.2. Route — `routes/web.php`

Route = "papan menu". Setiap URL yang dibuka user dicek di sini.

```php
// Halaman depan: cek login status
Route::get('/', function () {
    return auth()->check()          // sudah login?
        ? redirect()->route('dashboard')   // ya → dashboard
        : redirect()->route('login');      // tidak → halaman login
});

// Hanya untuk yang BELUM login (middleware 'guest')
Route::middleware('guest')->group(function () {
    Route::get('login', ...)->name('login');         // tampilkan form login
    Route::post('login', ...)->middleware('throttle:10,1')->name('login.store');
    Route::get('register', ...)->name('register');   // tampilkan form register
    Route::post('register', ...)->middleware('throttle:5,1')->name('register.store');

    // Lupa / reset password
    Route::get('forgot-password', ...)->name('password.request');
    Route::post('forgot-password', ...)->middleware('throttle:3,1')->name('password.email');
    Route::get('reset-password/{token}', ...)->name('password.reset');
    Route::post('reset-password', ...)->middleware('throttle:3,1')->name('password.update');
});

// Hanya untuk yang SUDAH login (middleware 'auth')
Route::middleware('auth')->group(function () {
    Route::get('dashboard', ...)->name('dashboard');
    Route::post('logout', ...)->name('logout');
});
```

**Penjelasan penting:**

| Konsep | Arti |
|---|---|
| `Route::get` | Route untuk metode GET (buka halaman di browser) |
| `Route::post` | Route untuk metode POST (submit form) |
| `middleware('guest')` | Penjaga: hanya izinkan yang BELUM login. Kalau sudah login → redirect ke dashboard |
| `middleware('auth')` | Penjaga: hanya izinkan yang SUDAH login. Kalau belum → redirect ke login |
| `middleware('throttle:10,1')` | Batasi maksimal 10 percobaan per menit per IP (anti brute-force). Kalau lebih → error 429 |
| `->name('login')` | Kasih nama ke route. Di Blade panggil pakai `route('login')`, hasilnya: `/login` |
| `Route::get('/', closure)` | Closure = fungsi anonim langsung, tanpa controller. Cocok buat route sederhana |

**Kenapa GET dan POST dipisah?**
- GET `/login` = tampilkan form (read-only)
- POST `/login` = proses data dari form (write)
- Ini konvensi RESTful. GET tidak boleh mengubah data.

---

### 3.3. Controller — `app/Http/Controllers/AuthController.php`

Controller = "koki" yang menerima request, memproses, lalu memilih tampilan/response.

#### Method `showLogin` & `showRegister`

```php
public function showLogin(): View
{
    return view('auth.login');
}
```
Cuma tugasnya satu: bilang ke Laravel "tampilkan file `resources/views/auth/login.blade.php`".
Tidak ada logika apa-apa di sini.

#### Method `login`

```php
public function login(Request $request)
{
    // 1. VALIDASI — cek input dari form
    $credentials = $request->validate([
        'login' => ['required', 'string'],       // wajib ada, teks
        'password' => ['required', 'string'],    // wajib ada, teks
    ]);

    // 2. CARI USER — bisa pakai email ATAU no HP
    $user = User::where('email', $credentials['login'])
        ->orWhere('phone', $credentials['login'])
        ->first();                                // ambil 1 hasil pertama

    // 3. CEK PASSWORD — Auth::attempt cek password hash di database
    if (! $user || ! Auth::attempt(
        ['email' => $user->email, 'password' => $credentials['password']],
        $request->boolean('remember')            // checkbox "Ingat saya"
    )) {
        // gagal → kembali ke form + tampilkan error
        return back()
            ->withErrors(['login' => 'Email / No. WhatsApp atau password salah.'])
            ->onlyInput('login');                // hanya field 'login' yang di-preserve
    }

    // 4. BUAT SESSION BARU — keamanan anti session fixation
    $request->session()->regenerate();

    // 5. REDIRECT — ke dashboard (atau halaman yang tadi mau dibuka)
    return redirect()->intended(route('dashboard'));
}
```

**Istilah yang perlu dipahami:**

| Istilah | Arti |
|---|---|
| `Request $request` | Objek yang berisi semua data dari user (input form, cookie, session, dll) |
| `$request->validate([...])` | Cek aturan input. Kalau gagal → otomatis redirect balik + isi `$errors` |
| `User::where('email', ...)->first()` | Query Eloquent: "cari user di tabel ms_users where email = ...", ambil 1 |
| `Auth::attempt([...])` | Cek apakah email ada di DB + password cocok (dibandingkan dengan hash). Return `true`/`false` |
| `$request->boolean('remember')` | Ambil value checkbox "remember" → `true` kalau dicentang |
| `back()` | Redirect ke halaman sebelumnya (form login) |
| `->withErrors([...])` | Isi `$errors` supaya bisa ditampilkan di Blade pakai `@error` |
| `session()->regenerate()` | Bikin session ID baru setelah login (keamanan) |
| `redirect()->intended(...)` | Redirect ke URL yang user tuju tadi, kalau ada. Kalau tidak ada, ke fallback |

**Kenapa login bisa email atau no HP?**
Karena kita cari user dulu pakai `where('email', ...)->orWhere('phone', ...)`.

Kalau user login pakai no HP:
1. Query cari: `WHERE email = '0812xxx' OR phone = '0812xxx'`
2. Ketemu user yang phone-nya `0812xxx`
3. `Auth::attempt` dipanggil pakai `email` user tersebut (bukan no HP-nya)
4. Karena `Auth::attempt` butuh email, kita ambil `$user->email` dari hasil query

#### Method `register`

```php
public function register(Request $request)
{
    // 1. VALIDASI — aturan lebih ketat
    $data = $request->validate([
        'name' => ['required', 'string', 'max:150'],
        'email' => ['required', 'email', 'max:150', 'unique:ms_users,email'],
        'phone' => ['required', 'string', 'regex:/^[0-9]{9,15}$/', 'unique:ms_users,phone'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    // 2. SIMPAN KE DATABASE
    $user = User::create([
        'name' => $data['name'],
        'email' => $data['email'],
        'phone' => $data['phone'],
        'password' => $data['password'],  // otomatis hash (lihat casts di User.php)
        'role' => 'customer',             // semua pendaftar web = customer
    ]);

    // 3. TIDAK AUTO-LOGIN — user diarahkan ke halaman depan dulu,
    //    lalu login manual lewat tombol "Masuk" di navbar
    return redirect()->to($this->homePathFor($user))
        ->with('success', 'Pendaftaran berhasil! Silakan masuk dengan akun kamu.');
}
```

**Penjelasan aturan validasi:**

| Aturan | Arti |
|---|---|
| `required` | Wajib diisi, tidak boleh kosong |
| `string` | Harus berupa teks |
| `email` | Harus format email yang valid (ada @, domain, dll) |
| `max:150` | Maksimal 150 karakter |
| `min:8` | Minimal 8 karakter |
| `confirmed` | Harus ada field `password_confirmation` yang isinya sama persis |
| `unique:ms_users,email` | Nilai ini belum ada di kolom `email` tabel `ms_users` |
| `regex:/^[0-9]{9,15}$/` | Harus angka saja, panjang 9-15 digit |

Kalau validasi gagal, Laravel otomatis:
1. Redirect balik ke form (data input tidak hilang pakai `old()`)
2. Isi `$errors` dengan pesan error per field
3. Di Blade, `@error('email')` akan menampilkan pesan error-nya

#### Method `logout`

```php
public function logout(Request $request)
{
    Auth::logout();                          // hapus login user dari session

    $request->session()->invalidate();       // buang semua data session
    $request->session()->regenerateToken();  // bikin token CSRF baru

    return redirect()->route('login');       // kirim ke halaman login
}
```

**Kenapa logout harus POST, bukan GET?**
Karena GET bisa dipanggil siapa saja (termasuk `<img src="/logout">` di halaman jahat).
POST tidak bisa dipanggil sembarangan tanpa token CSRF.

---

### 3.4. View (Blade) — `resources/views/`

#### Layout — `layouts/app.blade.php`

File ini "kerangka" yang dipakai semua halaman: navbar, footer, slot konten.

```blade
<title>@yield('title', 'Bramjono Transwisata')</title>
```
`@yield('title')` = ambil judul dari halaman anak. Kalau tidak diisi, pakai default.

```blade
@auth
    <a href="{{ route('dashboard') }}">Dashboard</a>
@else
    <a href="{{ route('login') }}">Masuk</a>
    <a href="{{ route('register') }}">Daftar</a>
@endauth
```
`@auth` = kondisi: "kalau user sudah login". `@else` = "kalau belum".

```blade
<main class="flex-1">
    @yield('content')     {{-- slot yang diisi halaman anak --}}
</main>
```

#### Form Login — `auth/login.blade.php`

```blade
@extends('layouts.app')          {{-- pakai layout --}}
@section('title', 'Masuk - Bramjono Transwisata')
@section('content')
    ...
@endsection
```

```blade
<form method="POST" action="{{ route('login.store') }}">
    @csrf
```
- `method="POST"` → submit pakai POST (bukan GET, biar data tidak keliatan di URL)
- `action="{{ route('login.store') }}"` → tujuan form: route POST login
- `@csrf` → token keamanan. **Wajib** di semua form POST. Kalau lupa → error 419.

```blade
<input name="login" value="{{ old('login') }}"
       class="input @error('login') input-error @enderror">
@error('login')
    <p class="text-red-600">{{ $message }}</p>
@enderror
```
- `old('login')` → ambil value lama dari session. Kalau validasi gagal, input tidak kosong.
- `@error('login')` → tampilkan error hanya jika field `login` gagal validasi.
- `input-error` → class CSS: border merah (lihat `app.css`).

```blade
<input type="checkbox" name="remember" value="1">
```
Dicentang → `remember=1` terkirim. Di controller dibaca pakai `$request->boolean('remember')`.

#### Form Register — `auth/register.blade.php`

Struktur sama dengan login, cuma field-nya lebih banyak:
`name`, `email`, `phone`, `password`.

**Penting:** `name` di setiap `<input>` harus sama persis dengan key di `$request->validate()`.

```blade
<input name="email" type="email" value="{{ old('email') }}">
```
`type="email"` → browser otomatis cek format email di sisi client. Tapi tetap wajib ada validasi server-side (di controller).

#### Dashboard — `dashboard.blade.php`

```blade
<h1>Halo, {{ auth()->user()->name }}!</h1>
<p>Kamu masuk sebagai {{ auth()->user()->role }}.</p>
```
- `auth()->user()` → objek user yang sedang login. Aman dipanggil karena route pakai `middleware('auth')` (belum login = tidak bakal sampai sini).
- `->name`, `->role` → ambil kolom dari tabel `ms_users`.

---

### 3.5. Styling — `resources/css/app.css`

```css
@theme {
    --color-brand-500: #e8890c;   /* orange utama */
    --color-brand-600: #cf7a08;   /* orange hover */
    --color-ink: #1b1b18;         /* teks utama */
    --color-paper: #f8f8f6;       /* background halaman */
}

@layer components {
    .input        /* gaya textbox bawaan */
    .input-error  /* tambahan merah kalau error */
    .btn-brand    /* tombol oranye lebar penuh */
    .btn-outline  /* tombol putih garis tepi */
}
```

Class `.input`, `.btn-brand` dsb dipakai berulang di banyak form.
Daripada tulis utility Tailwind panjang-panjang di tiap form, cukup pakai class kustom ini.

Kalau tambah class baru → jalankan `npm run build` (atau `npm run dev` untuk mode watch).

---

## 4. Konsep Keamanan yang Dipakai

| Konsep | Penjelasan |
|---|---|
| **Hashing password** | Password disimpan sebagai hash (`$2y$10$...`), bukan plain text. Tidak bisa dibalik ke password asli. Casting `hashed` di model bikin ini otomatis. |
| **CSRF token (`@csrf`)** | Setiap form POST punya token unik. Server cek token-nya sebelum proses. Mencegah form injection dari website lain. |
| **Session regeneration** | Setelah login/logout, session ID diganti. Mencegah session fixation (attacker nyisipin session ID-nya ke user korban). |
| **Middleware `auth`/`guest`** | Penjaga route. Halaman yang butuh login tidak bisa diakses tanpa session valid. |
| **`$fillable` di model** | Hanya kolom tertentu yang bisa diisi dari form. Mencegah mass assignment attack (user manipulasi form buat isi kolom `role` jadi `administrator`, misalnya). |
| **Validasi server-side** | `validate()` di controller. Bukan cuma di browser (browser bisa di-bypass pakai DevTools/curl). |
| **Rate limiting (`throttle`)** | Middleware bawaan Laravel. Login maks 10x/menit, register 5x/menit, forgot-password 3x/menit per IP. Mencegah brute-force password. |
| **Reset password via token** | Token acak di-hash sebelum disimpan di DB, berlaku 60 menit. Tautan dikirim via email (pakai broker bawaan Laravel). |

---

## 4.5. Toast Notifikasi (sukses/gagal)

Setelah login/register/logout/reset-password, user di-redirect dengan query `?status=...`
(e.g. `index.html?status=login_success`). Query ini dibaca di dua tempat:

1. **Halaman statis** (`public/js/app.js` → `initToast()`): bikin elemen `.app-toast`
   di pojok kanan atas, auto-hapus setelah 4 detik, lalu bersihkan query dari URL.
2. **Halaman Blade** (`layouts/app.blade.php`): render toast dari `request()->query('status')`
   memakai Tailwind, auto-hapus via inline `<script>`.

Status yang tersedia:

| Status | Pesan |
|---|---|
| `login_success` | Berhasil masuk! Selamat datang kembali. |
| `register_success` | Pendaftaran berhasil! Silakan masuk dengan akun kamu. |
| `logout_success` | Kamu sudah keluar. Sampai jumpa! |
| `reset_success` | Password berhasil diganti! Silakan masuk dengan password baru. |

Toast error (kredensial salah, validasi gagal) tetap ditampilkan inline di bawah field
terkait memakai `@error` — bukan toast, biar user tahu field mana yang perlu diperbaiki.

---

## 4.6. Loading State & Validasi Client-Side

- Semua input `required` — browser menolak submit form kosong sebelum sampai server.
- `minlength="8"` di password, `pattern="[0-9]{9,15}"` di no. HP (hint awal, server tetap
  validasi ulang).
- Form punya atribut `data-loading-form`. Saat submit, tombol jadi `disabled` dan teksnya
  berganti jadi "Memproses..."/"Mendaftar..." (lihat script di `layouts/app.blade.php`).
  Ini mencegah user klik dua kali sehingga data terkirim dobel.
- Konfirmasi password: field `password_confirmation` wajib diisi sama dengan `password`.
  Divalidasi server-side pakai rule `confirmed`.

---

## 4.7. Lupa / Reset Password

Alurnya:
1. User klik "Lupa password?" di halaman login → ke `/forgot-password`
2. Isi email → POST `/forgot-password` → Laravel bikin token acak, simpan hash-nya di
   tabel `password_reset_tokens`, kirim email berisi tautan reset
   (`MAIL_MAILER=log` → email masuk ke `storage/logs/laravel.log` saat development)
3. User buka tautan → form `/reset-password/{token}` → isi password baru (min 8 + konfirmasi)
4. Password di-update, token dihapus, redirect ke `/login` dengan toast `reset_success`

**PENTING — tabel `password_reset_tokens` harus dibuat manual** (konsisten dengan
convention project yang tidak pakai migration). Jalankan SQL ini di phpMyAdmin:

```sql
CREATE TABLE password_reset_tokens (
    email VARCHAR(255) NOT NULL,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Kalau tabel belum ada, form forgot-password menampilkan pesan error yang jelas
(bukan crash) berkat pengecekan `Schema::hasTable('password_reset_tokens')` di controller.

---

## 4.8. Rate Limiting (Anti Brute-Force)

Route auth dilindungi middleware `throttle` bawaan Laravel:

| Route | Batas |
|---|---|
| `POST /login` | 10 percobaan / menit / IP |
| `POST /register` | 5 percobaan / menit / IP |
| `POST /forgot-password` | 3 percobaan / menit / IP |
| `POST /reset-password` | 3 percobaan / menit / IP |

Kalau batas terlampaui, server merespons **429 Too Many Requests**.

---

## 4.9. Bahasa Indonesia untuk Pesan Validasi

`APP_LOCALE=id` di `.env` + file `lang/id/validation.php` & `lang/id/passwords.php`
membuat semua pesan validasi tampil dalam Bahasa Indonesia, contoh:

- `Kolom Email wajib diisi.` (bukan "The email field is required.")
- `Konfirmasi Password tidak cocok.`
- `Kami tidak menemukan akun dengan email tersebut.`

Aturan yang tidak ada di `lang/id/validation.php` otomatis fallback ke bahasa Inggris
(karena `APP_FALLBACK_LOCALE=en`).

---

## 5. Cara Test (Manual)

```powershell
php artisan serve       # terminal 1 — jalanin server
npm run dev             # terminal 2 — watch CSS (opsional)
```

Buka `http://localhost:8000`.

**Test register:**
1. Buka `/register`
2. Isi form kosong → submit → browser menolak (kolom `required`)
3. Isi password < 8 karakter → browser menolak (hint `minlength`)
4. Isi password & konfirmasi beda → submit → error "Konfirmasi Password tidak cocok."
5. Isi email yang sudah terdaftar → submit → error "Email sudah digunakan."
6. Isi form benar → submit → redirect ke halaman depan, muncul **toast hijau**
   "Pendaftaran berhasil! Silakan masuk dengan akun kamu." — navbar masih
   menampilkan tombol **Masuk** (user BELUM login)
7. Tekan **Masuk**, login dengan email tadi → baru dianggap login
8. Cek phpMyAdmin → tabel `ms_users` ada data baru, password-nya hash (bukan plain text)

**Test login:**
1. Dari halaman depan (hasil register, masih tombol **Masuk**) → buka `/login`
2. Login pakai email yang tadi → redirect ke halaman depan, muncul **toast hijau**
   "Berhasil masuk! Selamat datang kembali."
3. Klik ikon keluar di navbar → redirect ke `/login`, muncul **toast biru**
   "Kamu sudah keluar. Sampai jumpa!"
4. Login lagi pakai no. HP → juga berhasil
5. Login pakai password salah → inline error "Email / No. WhatsApp atau password salah."
6. Centang "Ingat saya" → tutup browser, buka lagi `/dashboard` → masih login
7. Login 11x berturut-turut dengan password salah → percobaan ke-11 kena **429 Too Many Requests**

**Test lupa password:**
1. Buka `/login` → klik "Lupa password?"
2. Isi email yang terdaftar → submit → muncul pesan hijau "Tautan reset password sudah dikirim"
3. Buka `storage/logs/laravel.log` → cari tautan `reset-password/...` → buka tautannya
4. Isi password baru + konfirmasi → submit → redirect ke `/login` dengan toast
   "Password berhasil diganti!"
5. Login dengan password baru → berhasil
6. (Opsional) buka tautan reset yang sama lagi → error "tidak valid atau sudah kedaluwarsa"

**Test middleware:**
1. Sudah login, buka `/login` → otomatis redirect ke halaman sesuai role
2. Logout, langsung buka `/dashboard` → otomatis redirect ke `/login`

---

## 6. Troubleshooting

| Error | Penyebab | Solusi |
|---|---|---|
| **419 Page Expired** | `@csrf` tidak ada di form, atau token session expired | Tambahin `@csrf` di dalam `<form>` |
| **404 Not Found** | Route belum didaftarkan di `web.php` | Cek `routes/web.php` |
| **419 di semua form** | Session driver bermasalah | Cek `SESSION_DRIVER=file` di `.env` |
| **429 Too Many Requests** | Terlalu banyak percobaan login/register (rate limiting) | Tunggu 1 menit lalu coba lagi |
| **"Table doesn't exist"** | Tabel `ms_users` belum ada di DB | Bikin manual di phpMyAdmin (lihat `TUTORIAL.md`), **jangan migrate** |
| **Reset password error "tabel belum dibuat"** | Tabel `password_reset_tokens` belum ada | Jalankan SQL CREATE TABLE di bagian 4.7 di phpMyAdmin |
| **Email reset tidak masuk** | `MAIL_MAILER=log` (default) | Buka `storage/logs/laravel.log`, cari tautan `reset-password/...` |
| **Redirect loop / error** | Middleware `auth` & `guest` tertukar | `login`/`register` = `guest`, `dashboard` = `auth` |
| **Password tidak cocok terus** | Password di DB plain text (bukan hash) | Hapus user lama, daftar ulang. Casting `hashed` otomatis hash |
| **`Vite manifest not found`** | CSS/JS belum di-build | `npm install && npm run build` |

---

## 7. Checklist Pengerjaan (buat catatan tim)

- [x] Tabel `ms_users` ada di phpMyAdmin (dibuat manual, tanpa migrate)
- [x] Tabel `password_reset_tokens` ada di phpMyAdmin (lihat SQL di bagian 4.7)
- [x] Model `User` sudah cocok: `$table`, `$fillable`, `casts: hashed`
- [x] Route GET + POST untuk login, register, dashboard, logout
- [x] Route lupa/reset password (forgot-password, reset-password/{token})
- [x] Middleware `guest` (form login/register) dan `auth` (dashboard, logout)
- [x] Middleware `throttle` di route login, register, forgot-password (anti brute-force)
- [x] `AuthController`: `showLogin`, `login`, `showRegister`, `register`, `logout`,
      `showForgotPassword`, `sendResetLink`, `showResetPassword`, `resetPassword`
- [x] Validasi server-side di semua form (termasuk `confirmed` untuk password)
- [x] Validasi client-side: `required`, `minlength`, `pattern` (hint awal di browser)
- [x] Konfirmasi password (`password_confirmation`) di register & reset password
- [x] Loading state: tombol submit disabled + teks "Memproses..." saat form dikirim
- [x] Toast notifikasi sukses (login, register, logout, reset) — query `?status=...`
- [x] View login, register, forgot-password, reset-password — extend `layouts.app`
- [x] `@csrf` di semua form POST
- [x] `old()` + `@error` untuk error handling UX
- [x] `APP_LOCALE=id` + `lang/id/validation.php` + `lang/id/passwords.php` (Bahasa Indonesia)
- [x] Class `.input`, `.btn-brand`, `.btn-outline` di `app.css`
- [x] Class `.app-toast` di `public/css/style.css` (toast halaman statis)
- [x] Logo di `public/assets/`
- [x] `npm run build` sukses
- [x] Test manual: register, login (email & WA), logout, middleware, validasi,
      toast, lupa password, rate limiting

---

## 8. File yang Terlibat (ringkasan)

```
app/Http/Controllers/AuthController.php    ← logic login/register/logout/reset password
app/Models/User.php                        ← model tabel ms_users
routes/web.php                             ← daftar route + middleware + throttle

resources/views/layouts/app.blade.php      ← kerangka navbar + footer + toast + loading JS
resources/views/auth/login.blade.php       ← form login
resources/views/auth/register.blade.php    ← form register (+ konfirmasi password)
resources/views/auth/forgot-password.blade.php ← form minta tautan reset
resources/views/auth/reset-password.blade.php  ← form ganti password baru
resources/views/dashboard.blade.php        ← halaman setelah login

resources/css/app.css                      ← warna brand + class form + disabled state
resources/js/app.js                        ← toggle menu mobile
public/js/app.js                           ← toast (initToast), auth state halaman statis
public/css/style.css                       ← style halaman statis + .app-toast

lang/id/validation.php                     ← pesan validasi Bahasa Indonesia
lang/id/passwords.php                      ← pesan broker reset password Bahasa Indonesia

public/assets/logo-bramjono.jpg            ← logo
database: db_transwisata, tabel ms_users   ← dibuat manual di phpMyAdmin
database: password_reset_tokens            ← dibuat manual di phpMyAdmin (lihat bagian 4.7)
```
