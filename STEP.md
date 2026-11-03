# STEP.md — Alur Pengerjaan Fitur (Template Tim)

> Panduan urutan kerja dari nol sampai selesai. Berlaku untuk **semua fitur**
> (auth, booking, paket wisata, jadwal, dll). Ikuti urutannya, jangan loncat.
> Contoh nyata yang sudah jadi: **fitur Login & Register** (baca bagian 3).

---

## 0. Kamus File — apa gunanya tiap file (buat yang baru kenal Laravel)

Kalau baru pertama kali pegang Laravel, baca bagian ini dulu.

### Analogi sederhana

Bayangin bikin website itu kayak buka **restoran**:

| Bagian Restoran | Padanan di Laravel | Folder |
|---|---|---|
| Pintu masuk + papan menu (meja 1 → nasi goreng) | **Route** — menerima URL dari browser, diarahkan ke "koki" yang tepat | `routes/web.php` |
| Koki yang masak pesanan | **Controller** — menerima request, validasi, proses, pilih mau sajikan "menu" apa | `app/Http/Controllers/` |
| Resep & bahan yang disimpan di gudang | **Model** — jembatan ke database, baca/tulis data tabel | `app/Models/` |
| Piring, taplak, hiasan makanan (tampilan menu) | **View (Blade)** — halaman HTML yang dilihat user | `resources/views/` |
| Gudang bahan mentah | **Database (MySQL)** | phpMyAdmin |
| Catatan pesanan user (nomor meja, jumlah) | **Request + Session** — data yang dibawa dari form | otomatis Laravel |

### Penjelasan tiap file

**`routes/web.php`** — Daftar "papan menu"
```
Setiap kali user buka URL, Laravel cek file ini:
  "GET /login"  → AuthController@showLogin   (tampilkan halaman login)
  "POST /login" → AuthController@login       (proses form login)
Kalau URL tidak ada di sini → error 404.
```

**`app/Http/Controllers/AuthController.php`** — "Koki" yang menangani login
```
Isinya method (fungsi):
  showLogin()  → cuma return view login (tampilan)
  login()      → terima input user, cek ke DB, kalau benar bikin session
  register()   → terima input, bikin user baru di DB, lalu diarahkan ke
                 halaman depan (belum login — user login manual lewat tombol "Masuk")
  logout()     → hapus session
```

**`app/Models/User.php`** — "Kartu katalog" tabel `ms_users`
```
Berkata ke Laravel:
  "Tabel saya namanya ms_users"
  "Kolom yang boleh diisi dari form cuma: name, email, phone, password, role"
  "Password yang masuk, otomatis di-hash (tidak plain text)"
```

**`resources/views/auth/login.blade.php`** — "Tampilan menu login"
```
HTML biasa + tambahan syntax Blade (tanda @):
  {{ ... }}           → tampilkan data (echo)
  @csrf               → token keamanan form
  @error('email')     → tampilkan pesan error kalau validasi gagal
  old('email')        → ambil value lama supaya form tidak kosong setelah error
```

**`resources/views/layouts/app.blade.php`** — "Kerangka restoran" (navbar + footer)
```
Semua halaman "extend" file ini, jadi navbar & footer cukup ditulis SEKALI.
Halaman lain cuma isi bagian kontennya pakai @section('content') ... @endsection
```

**`resources/css/app.css`** — "Cat warna & gaya"
```
Tailwind CSS: tulis class langsung di HTML (contoh: class="bg-orange-500 p-4")
File ini juga punya class kustom:
  .input      → gaya textbox (dipakai semua form)
  .btn-brand  → tombol oranye
  .btn-outline→ tombol putih garis tepi
Warna brand: brand-500 = orange, brand-600 = orange gelap (hover)
```

**`public/assets/`** — "Photo album"
```
Taruh gambar/logo di sini. Browser bisa akses langsung.
Panggil di Blade: {{ asset('assets/logo-bramjono.jpg') }}
```

### Istilah yang sering muncul

| Istilah | Arti |
|---|---|
| **Route** | Papan menu: URL → method controller mana |
| **Controller** | Koki: terima request, proses, pilih view |
| **Model** | Katalog database: baca/tulis tabel |
| **View / Blade** | Tampilan HTML yang dilihat user |
| **Migration** | Cara bawaan Laravel bikin tabel — **DI LARANG di proyek ini** (DB manual) |
| **Seeder** | Script isi data awal (mis. bikin akun admin) |
| **Middleware** | Penjaga pintu: `auth` = wajib login, `guest` = hanya belum login |
| **Session** | "Ingatan" server tentang user yang sedang login |
| **CSRF / `@csrf`** | Token keamanan form supaya tidak ada orang nakal kirim form palsu |
| **Eloquent** | Nama ORM Laravel — cara query DB pakai PHP, bukan SQL mentah |
| **Blade** | Syntax templating Laravel (tanda `@`) |
| **Vite / `npm run build`** | Tool rakit CSS/JS sebelum dipakai browser |

---

## 1. Peta Folder: mana FE, mana BE

Proyek ini **Laravel fullstack** (bukan API + SPA). FE dan BE ditempel lewat Blade.

### Backend (logic & data)

```
app/
├── Http/Controllers/     ← logic: nerima request, validasi, manggil model, milih view
│   └── AuthController.php
├── Models/               ← representasi tabel database
│   └── User.php          (tabel: ms_users)
├── Providers/            ← config framework (jarang disentuh)
routes/
└── web.php               ← daftar URL → controller method
database/
├── seeders/              ← data dummy/awal (mis. akun admin)
└── (migrations KOSONG — database dibikin manual di phpMyAdmin, jangan dihapus)
```

### Frontend (tampilan)

```
resources/
├── views/                ← halaman HTML (Blade)
│   ├── layouts/
│   │   └── app.blade.php     ← kerangka: navbar + footer (dipakai semua halaman)
│   ├── auth/
│   │   ├── login.blade.php
│   │   └── register.blade.php
│   └── dashboard.blade.php
├── css/
│   └── app.css           ← Tailwind + class kustom (.input, .btn-brand, dll)
└── js/
    └── app.js            ← JS kecil (toggle menu mobile)
public/
└── assets/               ← gambar/logo yang diakses browser (di-commit ke git)
```

### Alur request (dari browser sampai database)

```
Browser
  ↓  buka http://localhost:8000/login
routes/web.php            ← "GET /login" cocok → AuthController@showLogin
  ↓
AuthController            ← return view('auth.login')
  ↓
resources/views/auth/login.blade.php   ← HTML + Tailwind dirender
  ↓  user submit form
routes/web.php            ← "POST /login" cocok → AuthController@login
  ↓
AuthController@login      ← validasi input → Auth::attempt() → cek ke DB
  ↓
app/Models/User.php       ← query tabel ms_users lewat Eloquent
  ↓
MySQL (db_transwisata)
  ↓
sukses? → redirect ke dashboard | gagal? → redirect balik + error
```

**Ringkas:**
- **URL** → `routes/web.php`
- **Logic** → `app/Http/Controllers/`
- **Tampilan** → `resources/views/`
- **Data/DB** → `app/Models/` + tabel di MySQL
- **Styling** → `resources/css/app.css` (Tailwind utility + class kustom)
- **Asset gambar** → `public/assets/` (diakses via `asset('assets/...')`)

---

## 2. Urutan Pengerjaan Fitur Baru (dari 0)

Ikuti 8 langkah ini tiap bikin fitur baru.

### Langkah 0 — Pahami dulu

- [ ] Fitur ini butuh tabel apa saja? (cek `TUTORIAL.md` untuk struktur DB yang ada)
- [ ] Kalau tabel baru → **diskusi tim dulu**, bikin di phpMyAdmin manual, **JANGAN `php artisan migrate`**
- [ ] Kalau tabel sudah ada → lanjut. Kalau kolom kurang → tambah kolom di phpMyAdmin + update model

### Langkah 1 — Model (`app/Models/`)

Bikin/edit file model supaya cocok sama tabel.

```php
// contoh: app/Models/Booking.php
class Booking extends Model
{
    protected $table = 'tr_bookings';           // nama tabel di MySQL

    protected $fillable = [                     // kolom yang boleh diisi lewat create()
        'user_id',
        'schedule_id',
        'nama_pemesan',
        // ...
    ];
}
```

Ceklist:
- [ ] `$table` = nama tabel persis di phpMyAdmin
- [ ] `$fillable` = kolom yang user boleh isi (kolom lain jangan dimasukkan, biar aman)
- [ ] Relasi kalau perlu: `belongsTo`, `hasMany` (lihat model lain sebagai contoh)

### Langkah 2 — Route (`routes/web.php`)

Daftarkan URL → controller. Pisahkan pakai middleware:

```php
// contoh fitur booking
Route::middleware('auth')->group(function () {        // harus login dulu
    Route::get('booking', [BookingController::class, 'create'])->name('booking.create');
    Route::post('booking', [BookingController::class, 'store'])->name('booking.store');
});

Route::middleware('guest')->group(function () {       // hanya untuk belum login
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
});
```

Ceklist:
- [ ] Halaman yang butuh login → bungkus `middleware('auth')`
- [ ] Form login/register → bungkus `middleware('guest')`
- [ ] Kasih `->name('...')` supaya bisa dipanggil `route('...')` di view (jangan hardcode URL)
- [ ] GET untuk tampilkan halaman, POST untuk terima form

### Langkah 3 — Controller (`app/Http/Controllers/`)

Bikin file controller baru. Pola umum:

```php
class BookingController extends Controller
{
    // 1. Tampilkan form (GET)
    public function create(): View
    {
        return view('booking.create');           // arahkan ke view di resources/views
    }

    // 2. Proses form (POST)
    public function store(Request $request)
    {
        // a. Validasi input
        $data = $request->validate([
            'nama'   => ['required', 'string', 'max:150'],
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        // b. Simpan ke database
        Booking::create($data + ['user_id' => auth()->id()]);

        // c. Redirect + pesan sukses
        return redirect()->route('dashboard')->with('success', 'Booking berhasil!');
    }
}
```

Ceklist:
- [ ] Selalu `$request->validate(...)` — **jangan pernah percaya input browser**
- [ ] Simpan lewat `Model::create($data)` (kolom harus ada di `$fillable`)
- [ ] Sukses → `redirect()` (supaya refresh tidak submit ulang), gagal → `back()->withErrors(...)`
- [ ] Pakai `auth()->id()` untuk ambil ID user yang sedang login

### Langkah 4 — View (`resources/views/`)

Bikin file `.blade.php`. **Selalu extend layout** supaya navbar/footer konsisten:

```blade
{{-- resources/views/booking/create.blade.php --}}
@extends('layouts.app')

@section('title', 'Booking - Bramjono Transwisata')

@section('content')
    <div class="mx-auto max-w-md px-4 py-14">
        <div class="rounded-2xl border border-gray-100 bg-white p-8 shadow-sm">
            <h1 class="text-2xl font-bold">Form Booking</h1>

            <form method="POST" action="{{ route('booking.store') }}" class="mt-6 space-y-4">
                @csrf                                    {{-- WAJIB di setiap form POST --}}

                <div>
                    <label for="nama" class="mb-1.5 block text-sm font-semibold">Nama</label>
                    <input id="nama" name="nama" type="text"
                           value="{{ old('nama') }}"     {{-- old() supaya input tidak hilang saat error --}}
                           class="input @error('nama') input-error @enderror">
                    @error('nama')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-brand">Kirim</button>
            </form>
        </div>
    </div>
@endsection
```

Ceklist:
- [ ] `@extends('layouts.app')` + `@section('content')` — jangan bikin HTML dari nol
- [ ] `@csrf` di dalam setiap `<form method="POST">` — **wajib**, kalau lupa = error 419
- [ ] `value="{{ old('nama') }}"` — input tetap terisi kalau validasi gagal
- [ ] `@error('nama') ... @enderror` — tampilkan pesan error di bawah input
- [ ] Class form pakai yang sudah ada: `.input`, `.btn-brand`, `.btn-outline` (di `app.css`)
- [ ] Link antar halaman pakai `route('nama_route')`, bukan `href="/url/keras"`

### Langkah 5 — Styling (kalau perlu class baru)

Kalau butuh class form/tombol baru, tambah di `resources/css/app.css`:

```css
@layer components {
    .btn-baru {
        @apply inline-flex items-center rounded-lg bg-brand-500 px-4 py-2 text-sm font-semibold text-white;
    }
}
```

Lalu build ulang: `npm run build` (atau `npm run dev` untuk mode watch).

Ceklist:
- [ ] Utility Tailwind (spacing, warna, font) tulis langsung di Blade — tidak perlu ke CSS
- [ ] Class yang dipakai berulang di banyak tempat → bikin di `@layer components`
- [ ] Warna brand sudah didefinisikan: `brand-500` (orange), `brand-600` (hover), `ink` (teks), `paper` (background)

### Langkah 6 — Asset Gambar

- [ ] Taruh gambar di `public/assets/` (bukan folder `assets/` di root — itu tidak diakses browser)
- [ ] Panggil di Blade: `<img src="{{ asset('assets/nama-file.jpg') }}" alt="...">`

### Langkah 7 — Test Manual

```powershell
php artisan serve          # terminal 1
npm run dev                # terminal 2 (opsional, buat auto-rebuild CSS)
```

Buka `http://localhost:8000`, lalu tes:

- [ ] Halaman muncul, styling benar, responsive di HP
- [ ] Submit form kosong → muncul error, input tidak hilang
- [ ] Submit form benar → data masuk database (cek phpMyAdmin), redirect ke tujuan
- [ ] Akses halaman yang butuh login tanpa login → redirect ke `/login`
- [ ] (Kalau ada) Logout benar-benar menghapus session

Kalau berantakan, cek log: `php artisan pail` (lihat error Laravel real-time).

### Langkah 8 — Rapihin & Commit

```powershell
vendor\bin\pint            # format code sesuai standar Laravel
git add .
git commit -m "feat: tambah fitur booking"
```

Ceklist:
- [ ] `pint` jalan tanpa error
- [ ] Tidak ada `dd()` / `dump()` / `console.log` yang tertinggal
- [ ] Jangan commit `.env`

---

## 3. Contoh Nyata: Fitur Login & Register (sudah selesai)

Ini urutan persis yang dipakai waktu bikin auth — bisa dijadikan acuan.

| # | Langkah | File yang disentuh |
|---|---|---|
| 1 | Cek tabel `ms_users` sudah ada di phpMyAdmin | — (tidak migrate) |
| 2 | Isi `AuthController`: `showLogin`, `login`, `showRegister`, `register`, `logout` | `app/Http/Controllers/AuthController.php` |
| 3 | Daftarkan 6 route (GET/POST login, register, dashboard, logout) + middleware | `routes/web.php` |
| 4 | Bikin layout (navbar + footer) | `resources/views/layouts/app.blade.php` |
| 5 | Bikin form login | `resources/views/auth/login.blade.php` |
| 6 | Bikin form register | `resources/views/auth/register.blade.php` |
| 7 | Bikin halaman tujuan setelah login | `resources/views/dashboard.blade.php` |
| 8 | Definisikan class `.input`, `.btn-brand`, `.btn-outline` + warna brand | `resources/css/app.css` |
| 9 | Toggle menu mobile | `resources/js/app.js` |
| 10 | Copy logo ke public | `public/assets/logo-bramjono.jpg` |
| 11 | `npm run build` lalu test manual semua alur | — |

**Pelajaran dari auth (berlaku untuk fitur berikutnya):**
- Password **tidak pernah** disimpan plain text — model sudah punya cast `password => hashed`
- Login bisa pakai email **atau** no. WA (dicari di 2 field, tapi autentikasi tetap via email+password)
- `session()->regenerate()` setelah login sukses (keamanan)
- `Auth::logout()` + `session()->invalidate()` + `regenerateToken()` setelah logout

---

## 4. Daftar Fitur Selanjutnya (roadmap)

Gunakan alur yang sama (Langkah 0–8) untuk tiap baris:

| Fitur | Tabel | Route Contoh | Status |
|---|---|---|---|
| Login & Register | `ms_users` | `/login`, `/register` | ✅ Selesai |
| Edit Profil (customer) | `ms_users` | `/profile` | ✅ Selesai |
| Panel superadmin (dashboard, profil, kelola pengguna) | `ms_users` | `/superadmin`, `/superadmin/users` | ✅ Selesai |
| Profil admin/staf | `ms_users` | `/administrator/profile` | ✅ Selesai |
| Beranda (katalog paket) | `ms_travel_packages` | `/` | ⬜ |
| Detail Paket + Jadwal | `ms_travel_packages`, `tr_schedules` | `/paket/{id}` | ⬜ |
| Booking (form pesan) | `tr_bookings` | `/booking` | ⬜ |
| Riwayat Booking Saya | `tr_bookings` | `/pesanan` | ⬜ |
| Admin panel (CRUD) | semua | `/admin` (Filament) | ⬜ |

> Detail fitur edit profil & panel admin (termasuk cara nambah role Crew/Staf)
> ada di `PROFIL.md`.

---

## 5. Cheat Sheet Syntax Blade (singkat)

Buat temen yang belum pernah pakai Blade:

```blade
{{-- Komentar (tidak muncul di HTML hasil) --}}

{{-- Tampilkan data --}}
{{ auth()->user()->name }}
{{ $user->email }}
{{ route('dashboard') }}          {{-- hasilnya: http://localhost:8000/dashboard --}}
{{ asset('assets/logo.jpg') }}    {{-- hasilnya: http://localhost:8000/assets/logo.jpg --}}

{{-- Tampilkan data aman (escape HTML, cegah XSS) --}}
{!! $safeText !!}                 {{-- hindari, kecuali sudah yakin aman --}}

{{-- Form --}}
@csrf                              {{-- WAJIB di setiap form POST --}}
<input name="email" value="{{ old('email') }}">

{{-- Kondisi --}}
@auth
    <p>Kamu login sebagai {{ auth()->user()->name }}</p>
@else
    <a href="{{ route('login') }}">Masuk</a>
@endauth

@if($errors->any())
    <div>Ada {{ $errors->count() }} error</div>
@endif

{{-- Error per field --}}
@error('email')
    <p class="text-red-600">{{ $message }}</p>
@enderror

{{-- Loop --}}
@forelse($packages as $p)
    <li>{{ $p->nama_paket }} — Rp{{ number_format($p->harga_per_orang) }}</li>
@empty
    <li>Belum ada paket</li>
@endforelse

{{-- Layout --}}
@extends('layouts.app')
@section('content') ... @endsection
```

---

## 6. Cheat Sheet Command yang Sering Dipakai

```powershell
php artisan serve                  # jalanin server dev (buka localhost:8000)
php artisan pail                   # lihat log error real-time
php artisan tinker                 # REPL: tes kode PHP langsung (query DB, dll)
npm run dev                        # watch CSS/JS (auto-rebuild)
npm run build                      # build CSS/JS untuk production
vendor\bin\pint                    # format code sesuai standar Laravel
composer dump-autoload             # refresh daftar class (kalau bikin file baru error)
```

Contoh pakai tinker buat ngecek data:
```powershell
php artisan tinker
>>> App\Models\User::all()           # lihat semua user
>>> App\Models\User::count()         # jumlah user
>>> App\Models\User::find(1)         # cari user id=1
>>> exit
```

---

## 7. Git Workflow: Develop & Main

Aturan main Git di proyek ini cuma **2 branch**:

| Branch | Fungsi |
|---|---|
| `develop` | Semua aktivitas kerja sehari-hari — push/pull bebas di sini |
| `main` | Cuma untuk hasil akhir (final). **Jangan pernah kerja langsung di `main`** |

### Alur kerja sehari-hari

```powershell
# 1. SEBELUM mulai kerja — selalu tarik terbaru dari develop
git checkout develop
git pull origin develop

# 2. Kerja: edit file, commit berkala
git add .
git commit -m "feat: deskripsi singkat"

# 3. Push ke develop
git push origin develop
```

> **Sebelum push, pastikan sudah `git pull` dulu** — biar nggak conflict
> kalau temen baru saja push juga.

### Kalau mau rilis / final

`main` cuma diisi dari `develop` kalau tim sudah sepakat "ini versi final":

```powershell
git checkout main
git pull origin main
git merge develop
git push origin main
```

### Penamaan commit (biar rapi)

| Pola | Contoh | Kapan |
|---|---|---|
| `feat: ...` | `feat: tambah halaman katalog` | Fitur baru |
| `fix: ...` | `fix: error login remember me` | Bug fix |
| `docs: ...` | `docs: update TUTORIAL` | Cuma ubah dokumentasi |

---

## 8. Aturan Emas Tim

1. **Database 100% manual** — tidak ada `php artisan migrate`. Struktur DB = diskusi tim.
2. **Selalu `@csrf`** di setiap form POST.
3. **Selalu `validate()`** di controller — jangan percaya input browser.
4. **`$fillable` di model** = satu-satunya kolom yang boleh diisi dari form.
5. **Route pakai `->name()`** — view panggil `route('...')`, jangan hardcode URL.
6. **View extend `layouts.app`** — jangan duplikasi navbar/footer.
7. **`.env` jangan di-commit** (berisi APP_KEY & kredensial).
8. **Kalau struktur DB berubah, kabari semua anggota** + commit kode yang sesuai.
