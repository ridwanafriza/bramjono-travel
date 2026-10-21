# PROFIL.md — Progress Fitur Edit Profil

> Dokumen ini catatan **status fitur edit profil** (customer, superadmin, admin):
> apa yang sudah, apa yang belum, kenapa keputusannya begitu, dan **cara
> pengerjaan fase-fase berikutnya**. Ikuti urutan fase, jangan loncat.
>
> Terakhir diperbarui: **21 Oktober 2026** — status: **semua fase (0–6) selesai,
> menunggu crosscheck tim + commit**.

---

## 0. Ringkasan Status

| Fase | Isi | Status |
|---|---|---|
| 0 | Audit arsitektur & struktur proyek | ✅ Selesai |
| 1 | Fondasi: middleware `role`, `ProfileController`, route named, helper di model `User` | ✅ Selesai |
| 2 | **Customer**: halaman `/profile` (Blade), hapus `profile.html`, update semua link | ✅ Selesai (menunggu crosscheck) |
| 3 | **Superadmin**: layout shell admin (Blade) + halaman Profil Saya | ✅ Selesai |
| 4 | **Superadmin**: kelola user lain (tambah / edit / hapus pengguna) | ✅ Selesai (menunggu crosscheck) |
| 4b | Perbaikan crosscheck: dashboard `/superadmin` (Blade, data DB) + link pengguna di halaman statis → `/superadmin/users` + role terpusat di `User::ROLE_LABELS` (siap Crew/Staf) | ✅ Selesai |
| 5 | **Admin**: halaman Profil Saya di `/administrator/profile` (tanpa kelola user) | ✅ Selesai |
| 6 | Rapihin: `pint`, `npm run build`, cek route yatim, update roadmap `STEP.md` | ✅ Selesai |
| 5 | **Admin**: halaman Profil Saya (tidak bisa kelola user lain) | ⬜ Belum |
| 6 | Rapihin: `pint`, `npm run build`, update `STEP.md` roadmap | ⬜ Belum |

**Aturan kerja tim ini:** setelah satu role selesai → **berhenti dulu**, tim
crosscheck, baru lanjut fase berikutnya.

---

## 1. Arsitektur Proyek (hasil audit fase 0)

Proyek ini **Laravel fullstack dengan 2 sistem paralel**:

| Sistem | Lokasi | Cara kerja |
|---|---|---|
| **Statis** | `public/*.html` + `public/css/style.css` + `public/js/app.js` | HTML murni, data diisi JS lewat fetch ke endpoint JSON Laravel (`/me`, `/api/csrf`, `/api/bookings`) |
| **Dinamis (Blade)** | `resources/views/` — `layouts/app.blade.php`, `auth/*`, `dashboard` | Form POST biasa + `@csrf` + `validate()` + redirect + flash (pola resmi `STEP.md`) |
| **Filament** | `/admin` (`AdminPanelProvider`) | Panel admin terpisah, belum dipakai untuk profil |

### Kondisi awal fitur edit profil (sebelum diubah)

- **Customer** — `public/profile.html` → `handleProfileSave()` di `public/js/app.js`
  → `PUT /me` → `AuthController::updateProfile()` yang cuma balas **JSON**.
  Ada field **"Kota" yang tidak pernah dikirim dan tidak ada kolomnya di DB**,
  tombol "Ubah Foto" masih `demoAction()`.
- **Superadmin** — `public/superadmin.html` **tidak punya form edit profil sama sekali**
  (cuma nama statis "Super Admin" + avatar di topbar).
- **Admin** — `public/admin.html` **juga tidak punya** form edit profil (topbar "Administrator / AD").
- **Guard role** (superadmin/admin) saat itu **hanya ada di JavaScript**
  (`initAuth()` di `app.js`) — belum ada middleware role Laravel.

### Fakta database `ms_users` (MANUAL, jangan di-migrate)

```
id, name, email, phone, password, remember_token,
role enum('customer','administrator','superadmin'),
created_at, updated_at
```

> **Penting:** TIDAK ada kolom kota/city dan TIDAK ada kolom avatar/foto.
> Struktur DB = diskusi tim (lihat aturan emas di `STEP.md`).

---

## 2. Keputusan Desain (sudah disepakati)

| # | Keputusan | Alasan |
|---|---|---|
| 1 | **Field "Kota" dihapus** dari form profil | Tidak ada kolomnya di `ms_users`, dan DB dilarang di-migrate |
| 2 | Halaman profil customer pakai **route named `profile` (`/profile`)** + semua link di halaman statis diupdate | URL bersih, konsisten aturan "route pakai `->name()`" |
| 3 | **Ganti password sekalian** di form profil (password lama + baru + konfirmasi) | Fitur wajib akun, tidak perlu halaman terpisah |
| 4 | **Hanya superadmin** yang boleh kelola user lain; admin cukup edit profil sendiri | Sesuai pembagian wewenang tim |

---

## 3. Fase yang SUDAH selesai (0–2)

### Fase 0 — Audit
Memeriksa seluruh struktur: `routes/web.php`, `app/Http/Controllers/`,
`app/Models/`, `resources/views/`, `public/*.html`, `bootstrap/app.php`,
`TUTORIAL.md`, `STEP.md`, `AUTH.md`, plus struktur DB.

### Fase 1 — Fondasi

| File | Perubahan |
|---|---|
| `app/Http/Middleware/EnsureUserHasRole.php` | **Baru** — middleware `role:superadmin`, `role:administrator`. `admin` dianggap sama dengan `administrator` (legacy) |
| `bootstrap/app.php` | Daftarkan alias middleware: `$middleware->alias(['role' => EnsureUserHasRole::class])` |
| `app/Http/Controllers/ProfileController.php` | **Baru** — `show()`, `update()`, `updatePassword()`. Semua pakai `validate()` + pesan error Bahasa Indonesia |
| `routes/web.php` | Route named dalam `middleware('auth')`: `profile` (GET), `profile.update` (PUT), `profile.password` (PUT) |
| `app/Models/User.php` | Helper baru: `initials()` (inisial avatar), `roleLabel()`, `isSuperadmin()`, `isAdmin()` — dipakai ulang di fase admin |

### Fase 2 — Customer

| File | Perubahan |
|---|---|
| `resources/views/profile.blade.php` | **Baru** — pengganti `profile.html`. `@extends('layouts.app')`, kartu avatar (inisial + role), form **Informasi Akun** (Nama, No. WhatsApp, Email), form **Ganti Password**, pesan sukses flash, `old()` + `@error` |
| `public/profile.html` | **Dihapus** |
| `public/*.html` (9 halaman) | Link `href="profile.html"` → `href="/profile"` |
| `resources/views/layouts/app.blade.php` | Link profil → `route('profile')`, tambah link **Panel** khusus admin/superadmin |
| `public/js/app.js` | Hapus `handleProfileSave()` + dead code (`formError`, `clearFormError`, `setBusy`, `errorText`) |
| `routes/web.php` + `AuthController` | Route `PUT me` + method `updateProfile()` **dihapus** (sudah digantikan `ProfileController`) |

### Hasil tes end-to-end (fase 2)

| Skenario | Hasil |
|---|---|
| Buka `/profile` tanpa login | redirect `/login` ✅ |
| Login customer → buka `/profile` | 200, data dari DB ✅ |
| Simpan perubahan nama | tersimpan + flash sukses ✅ |
| Email dipakai user lain | error "Email sudah dipakai akun lain." ✅ |
| Password lama salah | error "Password lama salah." ✅ |
| Ganti password benar | tersimpan (hashed otomatis) ✅ |
| `npm run build` + `vendor\bin\pint` | sukses / passed ✅ |

**Catatan:**
- Tombol **"Ubah Foto"** sengaja dibuat `disabled` + keterangan "belum tersedia"
  karena belum ada kolom avatar. Kalau mau aktif → tambah kolom manual di
  phpMyAdmin + simpan ke `public/storage` (bahas dulu dengan tim).
- Akun admin/superadmin **belum ada** di DB (semua user role `customer`).

---

## 4. Fase yang BELUM / Pekerjaan Berikutnya

### Fase 3 — Superadmin: shell admin (Blade) + halaman Profil Saya

**Tujuan:** punya layout admin ala `superadmin.html` yang ditulis Blade
(supaya bisa nampilin data login asli + jadi dasar semua halaman admin nanti),
lalu halaman profil untuk superadmin.

**Langkah kerja (ikuti Langkah 0–8 `STEP.md`):**

1. **Siapkan akun superadmin dulu** (DB manual, tidak boleh migrate).
   Bisa lewat `php artisan tinker`:
   ```php
   App\Models\User::create([
       'name' => 'Super Admin',
       'email' => 'superadmin@bramjono.test',
       'phone' => '081200000001',
       'password' => 'password',   // otomatis hash (casts di model)
       'role' => 'superadmin',
   ]);
   ```
   (Atau insert manual via phpMyAdmin, password harus hash `Hash::make()`.)

2. **Route** di `routes/web.php` — pisahkan per role:
   ```php
   Route::middleware(['auth', 'role:superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
       Route::get('profile', [SuperadminProfileController::class, 'show'])->name('profile.show');
       // fase 4 menyusul: users.index, users.store, users.update, users.destroy
   });
   ```

3. **Layout shell admin** — `resources/views/layouts/admin.blade.php`
   - `@yield('title')` + `@yield('content')`
   - `@include('partials.admin-sidebar')` (sidebar: Dashboard, Paket, Sewa, Jadwal, Kendaraan, Pemesanan, Pengguna, Profil)
   - Topbar: nama login asli `{{ auth()->user()->name }}` + avatar inisial `{{ auth()->user()->initials() }}`
   - Styling: **pakai `public/css/style.css`** (class `.admin-shell`, `.sidebar`, `.side-link`, `.form-card`, `.btn btn-outline`, dll) supaya tampilan identik dengan halaman admin statis. Cukup `<link rel="stylesheet" href="{{ asset('css/style.css') }}">` — **tidak perlu `npm run build`**.
   - Logout: form POST biasa ke `route('logout')` + `@csrf` (bukan JS fetch).

4. **Controller** `app/Http/Controllers/Superadmin/ProfileController.php`
   - `show()` → view profil superadmin (bisa tampilkan juga daftar ringkas user)
   - `update()` + `updatePassword()` → **bisa pinjam pola yang sudah ada** di
     `ProfileController` milik customer, atau bikin method bersama.
     Saran: bikin trait `app/Http/Concerns/UpdatesProfile.php` berisi
     `updateProfile()` + `updatePassword()` lalu dipakai kedua controller
     (supaya aturan validasi tidak duplikat).

5. **View** `resources/views/superadmin/profile.blade.php` — `@extends('layouts.admin')`,
   form Informasi Akun + form Ganti Password, pola `@csrf` + `@method('PUT')` +
   `old()` + `@error` + flash success **sama persis** dengan `profile.blade.php`.

6. **Test manual** (`php artisan serve`):
   - Login superadmin → buka `/superadmin/profile`
   - Ganti nama → cek DB, muncul pesan sukses
   - Ganti password salah/lama → muncul error
   - Login customer → buka `/superadmin/profile` → **403** (middleware `role`)

7. **Rapihin** `vendor\bin\pint` lalu commit `feat: halaman profil superadmin`.

### Fase 3 — Superadmin: shell admin + halaman Profil Saya ✅

| File | Perubahan |
|---|---|
| `app/Http/Concerns/UpdatesProfile.php` | **Baru** — trait bersama berisi `update()` + `updatePassword()` (validasi profil & password cukup sekali, dipakai customer/superadmin/admin). Route tujuan redirect via method abstrak `profileRouteName()` — **bukan properti**, karena PHP melarang override properti trait dengan nilai beda |
| `app/Http/Controllers/ProfileController.php` | Refactor: logic update pindah ke trait, tinggal `show()` + implement `profileRouteName()` → `'profile'` |
| `app/Http/Controllers/Superadmin/ProfileController.php` | **Baru** — `show()` + trait `UpdatesProfile`, `profileRouteName()` → `'superadmin.profile.show'` |
| `resources/views/layouts/admin.blade.php` | **Baru** — shell panel: sidebar include, topbar nama+inisial login asli, flash `success`/`error`, logout form POST, toggle sidebar. Styling pakai `public/css/style.css` (tanpa `npm run build`) |
| `resources/views/partials/admin-sidebar.blade.php` | **Baru** — sidebar adaptif per role: label SUPERADMIN/ADMIN, link "Pengguna" **hanya superadmin** (di-guard `Route::has()` + `isSuperadmin()`), link operasional lain masih ke halaman statis `public/admin-*.html` sampai fitur CRUD Blade-nya dibuat |
| `resources/views/superadmin/profile.blade.php` | **Baru** — form Informasi Akun + Ganti Password, pola `@csrf` + `@method('PUT')` + `old()` + `@error` sama persis profil customer |
| `public/css/style.css` | + class kecil `.alert-success` & `.field-error` (dekat `.form-error` yang sudah ada) |
| `routes/web.php` | Grup `middleware(['auth','role:superadmin'])->prefix('superadmin')->name('superadmin.')` — 3 route profil |

**Akun superadmin dibuat via tinker** (DB manual, bukan migrate):
`superadmin@bramjono.test` / `password` (role `superadmin`).

### Fase 4 — Superadmin: kelola pengguna ✅

| File | Perubahan |
|---|---|
| `app/Http/Controllers/Superadmin/UserManagementController.php` | **Baru** — `index()` (+search nama/email), `create()`, `store()`, `edit()`, `update()` (password opsional — kosong = hash lama dipertahankan), `destroy()` |
| `resources/views/superadmin/users/index.blade.php` | **Baru** — tabel (Nama, Email, WA, Role, Terdaftar, Aksi) + form hapus tersembunyi `@method('DELETE')` + confirm + pencarian |
| `resources/views/superadmin/users/create.blade.php` | **Baru** — form tambah, field role = `<select>` customer/administrator/superadmin |
| `resources/views/superadmin/users/edit.blade.php` | **Baru** — form ubah, password opsional (placeholder "Biarkan kosong kalau tidak diganti") |
| `routes/web.php` | 6 route manual (lebih eksplisit dari `Route::resource`): `superadmin.users.index|create|store|edit|update|destroy` — tanpa `show` |

**Keamanan yang diterapkan:**
- `role` hanya lewat `Rule::in(['customer','administrator','superadmin'])` — input `role=root` ditolak & user tidak tercipta (tes membuktikan)
- Hapus akun sendiri → ditolak
- Hapus superadmin terakhir → ditolak (dicek `where('role','superadmin')->count() <= 1`)

### Hasil tes end-to-end (fase 3–4)

| Skenario | Hasil |
|---|---|
| `/superadmin/profile` tanpa login | redirect `/login` ✅ |
| Login superadmin → buka `/superadmin/profile` | 200, nama & email asli dari DB, sidebar tampil link Pengguna ✅ |
| Ganti nama / email / WA | tersimpan + flash sukses + redirect ✅ |
| Email dipakai user lain | error "Email sudah dipakai akun lain." ✅ |
| Password lama salah | error "Password lama salah." ✅ |
| Ganti password benar | tersimpan (hash) + flash ✅ |
| `/superadmin/users` | daftar user dari DB + search jalan ✅ |
| Tambah admin baru | masuk DB role `administrator`, bisa dipakai login ✅ |
| Edit user, password dikosongkan | nama berubah, **hash password tidak berubah** ✅ |
| Edit user + password baru | hash baru aktif (bisa login dgn sandi baru) ✅ |
| Insert `role=root` | ditolak validasi, user tidak tercipta ✅ |
| Hapus akun sendiri | ditolak, akun masih ada ✅ |
| Hapus superadmin (saat ada 2) | boleh — yang dilarang hanya superadmin *terakhir* ✅ |
| Login admin → `/superadmin/users` & `/superadmin/profile` | **403** ✅ |
| Login customer → `/superadmin/*` | **403** ✅ |
| Login admin → `/profile` (customer) | 200 ✅ |
| `vendor\bin\pint` | passed ✅ |

**Catatan:**
- Belum ada commit (sesuai permintaan — biar tim crosscheck dulu sebelum di-commit).
- Password & nama akun superadmin sudah **dikembalikan** ke semula
  (`superadmin@bramjono.test` / `password`) setelah tes.
- Link sidebar menuju `public/admin-*.html` masih halaman statis — sengaja,
  karena fitur CRUD paket/jadwal/dll belum masuk roadmap profil ini.

### Perbaikan setelah crosscheck (21 Okt) — halaman pengguna harus dari DB

**Masalah yang ditemukan tim:** setelah login superadmin masih mendarat di
`superadmin.html` (mockup statis), dan link "Pengguna" di sidebar statis menuju
`admin-users.html` (data dummy, tidak ada tombol ubah) — jadi terkesan halaman
pengguna tidak terkoneksi DB & tidak bisa edit nama.

| # | Perbaikan | File |
|---|---|---|
| 1 | **Dashboard superadmin versi Blade** (`GET /superadmin`) — statistik pengguna asli dari `ms_users` + tabel 5 pengguna terbaru + quick link. Login superadmin sekarang mendarat di sini, bukan mockup | `Superadmin/DashboardController.php` (baru), `resources/views/superadmin/dashboard.blade.php` (baru), route `superadmin.dashboard` |
| 2 | Login superadmin → `/superadmin` (Blade). `redirectUsersTo` di `bootstrap/app.php` ikut disamakan | `AuthController::homePathFor()`, `bootstrap/app.php` |
| 3 | **Semua link "Pengguna" di halaman statis** (superadmin.html + 5 halaman admin-*.html) → `/superadmin/users` (halaman DB-driven). Mockup `admin-users.html` **dihapus** (mengikuti pola fase 2 hapus `profile.html`) | `public/superadmin.html`, `public/admin-{packages,bookings,rentals,schedules,vehicles}.html`, `public/admin-users.html` DIHAPUS |
| 4 | **Role terpusat di model `User`**: `User::ROLE_LABELS` (konstanta), `roleOptions()`, `roleValues()`. Validasi controller & select form kelola pengguna semuanya baca dari sini | `app/Models/User.php`, `UserManagementController`, views `users/create` & `users/edit` |

**Cara menambah role baru (Crew & Staf) nanti:**
1. Tambah baris di `User::ROLE_LABELS`, mis. `'crew' => 'Crew'`, `'staf' => 'Staf'`
2. Tambah enum kolom `role` di phpMyAdmin (`ALTER TABLE ms_users MODIFY role ENUM(...)` — **diskusi tim dulu**, DB 100% manual)
3. Selesai — validasi form, select role, tabel, dan badge otomatis ikut (semua baca `ROLE_LABELS`)
4. Kalau Crew/Staf butuh akses panel sendiri: tambah route grup `role:crew` /
   gabung ke `role:administrator` di `EnsureUserHasRole` (middleware sudah
   mendukung `...$roles` variadic, tinggal `Route::middleware('role:administrator,crew')`)

**Hasil tes ulang:**

| Skenario | Hasil |
|---|---|
| Login superadmin | redirect `/superadmin` (Blade) ✅ |
| Dashboard | statistik & nama user asli dari DB, tidak ada data dummy ✅ |
| `/superadmin/users` | daftar dari DB ✅ |
| Edit nama user customer via form | berubah di DB, tampil di index & form edit ✅ |
| Tambah akun administrator baru | masuk DB, bisa dipakai login ✅ |
| `vendor\bin\pint` | passed ✅ |

### Fase 5 — Admin: halaman Profil Saya ✅

**Tujuan:** admin (`administrator`/`admin`) punya halaman profil sendiri,
**tanpa** akses kelola user.

| File | Perubahan |
|---|---|
| `app/Http/Controllers/Admin/ProfileController.php` | **Baru** — `show()` + trait `UpdatesProfile`, `profileRouteName()` → `'admin.profile.show'` |
| `resources/views/admin/profile.blade.php` | **Baru** — `@extends('layouts.admin')`, form Informasi Akun + Ganti Password, pola sama persis profil superadmin (sidebar otomatis tanpa link "Pengguna" karena role bukan superadmin) |
| `routes/web.php` | Grup `middleware(['auth','role:administrator'])->prefix('administrator')->name('admin.')` — **prefix `administrator`, bukan `admin`**, karena `/admin` sudah dipakai Filament (`AdminPanelProvider->path('admin')`) |
| `public/admin.html` | Sidebar + link "Profil Saya" → `/administrator/profile` |
| `resources/views/layouts/app.blade.php` | Link "Panel" navbar: superadmin → `/superadmin`, admin → `/administrator/profile` |
| `AuthController::homePathFor()` + `bootstrap/app.php` | Login admin → `/administrator/profile` (Blade), bukan `admin.html` (demo) |

**Akun admin dibuat via tinker:** `admin@bramjono.test` / `password` (role `administrator`).

### Fase 6 — Rapihin & Dokumentasi ✅

- [x] `vendor\bin\pint` — passed
- [x] `npm run build` — sukses
- [x] Cek `route:list` — tidak ada route yatim; endpoint JSON `/me`,
  `/api/csrf`, `/api/bookings` **masih dipakai** halaman statis
  (`app.js` fetch ke situ) jadi dipertahankan
- [x] Update roadmap di `STEP.md` bagian 4 — Edit Profil + panel admin ✅
- [x] Test manual seluruh alur (customer → admin → superadmin) via script HTTP — lulus semua
- [ ] Commit — **belum** (menunggu crosscheck tim; nanti:
      `feat: edit profil semua role + panel superadmin`, lalu `docs: update STEP.md roadmap edit profil`)

### Hasil tes end-to-end (fase 5)

| Skenario | Hasil |
|---|---|
| `/administrator/profile` tanpa login | redirect `/login` ✅ |
| Login admin | redirect `/administrator/profile`, nama asli dari DB, sidebar tanpa link Pengguna ✅ |
| Edit nama | tersimpan di DB + flash ✅ |
| Password lama salah | error ✅ |
| Ganti password benar | tersimpan, logout → login dgn sandi baru berhasil ✅ |
| Admin GET `/superadmin`, `/superadmin/profile`, `/superadmin/users` | **403** semua ✅ |
| Superadmin GET `/administrator/profile` | 403 (punya halaman sendiri) ✅ |

---

## 5. Cara Test Manual (semua role)

```powershell
php artisan serve        # terminal 1
npm run dev              # terminal 2 (opsional, mode watch CSS)
```

| Role | URL profil | Akses kelola user |
|---|---|---|
| Customer | `/profile` | ❌ |
| Admin | `/administrator/profile` | ❌ 403 |
| Superadmin | `/superadmin/profile` | ✅ `/superadmin/users` |

> Login untuk crosscheck:
> - Superadmin: `superadmin@bramjono.test` / `password`
> - Admin: `admin@bramjono.test` / `password`
>
> (keduanya dibuat via tinker di DB `db_transwisata`, tabel `ms_users`)

Checklist per halaman profil:
- [ ] Halaman butuh login tanpa login → redirect `/login`
- [ ] Submit form kosong → muncul error per field, input tidak hilang (`old()`)
- [ ] Data tersimpan → cek phpMyAdmin, muncul pesan sukses, **redirect** (bukan render ulang POST)
- [ ] Password disimpan sebagai **hash**, bukan plain text
- [ ] Role lain membuka halaman → **403**

---

## 6. Troubleshooting

| Error | Penyebab | Solusi |
|---|---|---|
| **419 Page Expired** | `@csrf` lupa / token expired | Tambah `@csrf` di dalam `<form>` |
| **403** saat buka halaman role | Middleware `role` bekerja (atau role salah) | Cek kolom `role` user di DB, cek alias `role` di `bootstrap/app.php` |
| **Undefined variable $request** | Method controller pakai `$request` tapi tidak nerima `Request $request` | Tambah parameter `Request $request` (pernah kejadian di fase 2) |
| **Halaman admin tampil tapi nama statis** | View lupa pakai `auth()->user()->name` | Ganti dengan data login asli dari layout Blade |
| **Route `/admin/profile` bentrok Filament** | Prefix `admin` sudah dipakai panel Filament | Ganti prefix, cek `php artisan route:list` |
| **`Vite manifest not found`** | CSS/JS belum di-build | `npm install && npm run build` |
| **Table doesn't exist** | Tabel belum dibuat manual | Buat di phpMyAdmin (lihat `TUTORIAL.md`), **jangan migrate** |

---

## 7. File yang Terlibat (ringkasan semua fase)

```
app/Http/Concerns/UpdatesProfile.php                  ← trait bersama update profil + password (BARU fase 3)
app/Http/Controllers/ProfileController.php            ← logic edit profil customer (pakai trait)
app/Http/Controllers/Admin/ProfileController.php      ← profil admin, prefix /administrator (BARU fase 5)
app/Http/Controllers/Superadmin/DashboardController.php ← dashboard Blade /superadmin, data dari DB (BARU)
app/Http/Controllers/Superadmin/ProfileController.php ← profil superadmin (BARU fase 3)
app/Http/Controllers/Superadmin/UserManagementController.php ← kelola pengguna (BARU fase 4)
app/Http/Middleware/EnsureUserHasRole.php             ← middleware role:superadmin/administrator (BARU)
app/Models/User.php                                   ← + ROLE_LABELS/roleOptions()/roleValues() + helpers initials/roleLabel/isSuperadmin/isAdmin
routes/web.php                                        ← route profile + grup superadmin (dashboard, profile, users) + grup admin (profile)
bootstrap/app.php                                     ← alias middleware 'role' + redirect login per role
public/css/style.css                                  ← + .alert-success & .field-error

resources/views/profile.blade.php                     ← halaman profil customer (BARU)
resources/views/layouts/app.blade.php                 ← navbar link /profile + link Panel
resources/views/layouts/admin.blade.php               ← shell panel admin (BARU fase 3)
resources/views/partials/admin-sidebar.blade.php      ← sidebar adaptif role (BARU fase 3)
resources/views/superadmin/dashboard.blade.php        ← dashboard superadmin (BARU — statistik dari DB)
resources/views/superadmin/profile.blade.php          ← profil superadmin (BARU fase 3)
resources/views/superadmin/users/index.blade.php      ← daftar pengguna dari DB (BARU fase 4)
resources/views/superadmin/users/create.blade.php     ← tambah pengguna (BARU fase 4)
resources/views/superadmin/users/edit.blade.php       ← ubah pengguna, termasuk nama (BARU fase 4)
resources/views/admin/profile.blade.php               ← profil admin (BARU fase 5)

public/profile.html                                   ← DIHAPUS (sudah digantikan Blade)
public/admin-users.html                               ← DIHAPUS (sudah digantikan /superadmin/users)
public/js/app.js                                      ← handleProfileSave() dihapus
public/*.html                                         ← link profile.html → /profile; link "Pengguna" → /superadmin/users
```

**Sisa pekerjaan fitur ini:** commit setelah crosscheck tim. Setelah itu fitur
berikutnya di roadmap `STEP.md` (katalog paket, booking, dll).
