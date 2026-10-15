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
- Register → data masuk DB, user langsung auto-login
- Login pakai email ATAU no. WhatsApp
- Logout
- Halaman dashboard (placeholder, nanti diisi fitur lain)
- Validasi form (kosong, duplikat, password kurang panjang, dll)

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
   3. Auth::login()   — bikin session, user dianggap login
   4. redirect()      — pindah ke /dashboard
        ↓
resources/views/dashboard.blade.php  →  tampil "Halo, nama!"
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
    Route::post('login', ...)->name('login.store');  // proses form login
    Route::get('register', ...)->name('register');   // tampilkan form register
    Route::post('register', ...)->name('register.store'); // proses form register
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
        'password' => ['required', 'string', 'min:8'],
    ]);

    // 2. SIMPAN KE DATABASE
    $user = User::create([
        'name' => $data['name'],
        'email' => $data['email'],
        'phone' => $data['phone'],
        'password' => $data['password'],  // otomatis hash (lihat casts di User.php)
        'role' => 'customer',             // semua pendaftar web = customer
    ]);

    // 3. AUTO LOGIN — user tidak perlu login ulang setelah daftar
    Auth::login($user);

    // 4. SESSION BARU
    $request->session()->regenerate();

    // 5. REDIRECT KE DASHBOARD
    return redirect()->route('dashboard');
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

---

## 5. Cara Test (Manual)

```powershell
php artisan serve       # terminal 1 — jalanin server
npm run dev             # terminal 2 — watch CSS (opsional)
```

Buka `http://localhost:8000`.

**Test register:**
1. Buka `/register`
2. Isi form kosong → submit → muncul error "wajib diisi" di tiap field
3. Isi email yang sudah terdaftar → submit → error "sudah digunakan"
4. Isi password < 8 karakter → submit → error "minimal 8"
5. Isi form benar → submit → redirect ke dashboard, tampil "Halo, nama!"
6. Cek phpMyAdmin → tabel `ms_users` ada data baru, password-nya hash (bukan plain text)

**Test login:**
1. Logout dari dashboard
2. Buka `/login`
3. Login pakai email yang tadi → berhasil, masuk dashboard
4. Logout, login lagi pakai no. HP → juga berhasil
5. Login pakai password salah → error "Email / No. WhatsApp atau password salah"
6. Centang "Ingat saya" → tutup browser, buka lagi `/dashboard` → masih login

**Test middleware:**
1. Sudah login, buka `/login` → otomatis redirect ke `/dashboard`
2. Logout, langsung buka `/dashboard` → otomatis redirect ke `/login`

---

## 6. Troubleshooting

| Error | Penyebab | Solusi |
|---|---|---|
| **419 Page Expired** | `@csrf` tidak ada di form, atau token session expired | Tambahin `@csrf` di dalam `<form>` |
| **404 Not Found** | Route belum didaftarkan di `web.php` | Cek `routes/web.php` |
| **419 di semua form** | Session driver bermasalah | Cek `SESSION_DRIVER=file` di `.env` |
| **"Table doesn't exist"** | Tabel `ms_users` belum ada di DB | Bikin manual di phpMyAdmin (lihat `TUTORIAL.md`), **jangan migrate** |
| **Redirect loop / error** | Middleware `auth` & `guest` tertukar | `login`/`register` = `guest`, `dashboard` = `auth` |
| **Password tidak cocok terus** | Password di DB plain text (bukan hash) | Hapus user lama, daftar ulang. Casting `hashed` otomatis hash |
| **`Vite manifest not found`** | CSS/JS belum di-build | `npm install && npm run build` |

---

## 7. Checklist Pengerjaan (buat catatan tim)

- [x] Tabel `ms_users` ada di phpMyAdmin (dibuat manual, tanpa migrate)
- [x] Model `User` sudah cocok: `$table`, `$fillable`, `casts: hashed`
- [x] Route GET + POST untuk login, register, dashboard, logout
- [x] Middleware `guest` (form login/register) dan `auth` (dashboard, logout)
- [x] `AuthController`: `showLogin`, `login`, `showRegister`, `register`, `logout`
- [x] Validasi server-side di semua form
- [x] View login, register, dashboard — extend `layouts.app`
- [x] `@csrf` di semua form POST
- [x] `old()` + `@error` untuk error handling UX
- [x] Class `.input`, `.btn-brand`, `.btn-outline` di `app.css`
- [x] Logo di `public/assets/`
- [x] `npm run build` sukses
- [x] Test manual: register, login (email & WA), logout, middleware, validasi

---

## 8. File yang Terlibat (ringkasan)

```
app/Http/Controllers/AuthController.php    ← logic login/register/logout
app/Models/User.php                        ← model tabel ms_users
routes/web.php                             ← daftar route + middleware

resources/views/layouts/app.blade.php      ← kerangka navbar + footer
resources/views/auth/login.blade.php       ← form login
resources/views/auth/register.blade.php    ← form register
resources/views/dashboard.blade.php        ← halaman setelah login

resources/css/app.css                      ← warna brand + class form
resources/js/app.js                        ← toggle menu mobile
public/assets/logo-bramjono.jpg            ← logo

database: db_transwisata, tabel ms_users   ← dibuat manual di phpMyAdmin
```
