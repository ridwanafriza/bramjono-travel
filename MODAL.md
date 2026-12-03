# Sistem Modal — Panduan untuk Tambah Fitur Baru

Dokumen ini buat kamu yang mau nambahin fitur baru yang punya input
(tambah / edit / hapus). Semua fitur input di panel admin pakai **modal**
(jendela popup) supaya user tidak pindah halaman.

Baca bagian **"Langkah Tambah Modul Baru"** kalau mau langsung praktek.
Contoh yang sudah jadi dan bisa ditiru:

- `resources/views/superadmin/users/index.blade.php` (paling lengkap)
- `resources/views/admin/schedules/index.blade.php`
- `resources/views/admin/packages/index.blade.php`

---

## 1. File-file yang Terlibat

| File | Tugas |
|------|-------|
| `public/js/modal.js` | Buka/tutup modal, isi form dari `data-form`, modal konfirmasi |
| `resources/views/components/modal.blade.php` | Template `<x-modal>` — tinggal pakai |
| `resources/views/partials/confirm-modal.blade.php` | Modal konfirmasi global (hapus, logout) |
| `public/js/foto-preview.js` | Pratinjau foto sebelum diunggah |
| `app/Http/Controllers/Controller.php` | `redirectModalBack()` — balik ke modal saat validasi gagal |
| `public/css/style.css` | Style `.modal`, `.modal-card`, `.modal-card--wide`, `.modal-body` |

**Tidak perlu daftar script lagi** — dua layout sudah memuat semuanya:

- `layouts/admin.blade.php` → `modal.js` + `foto-preview.js` + `confirm-modal`
- `layouts/app.blade.php` → `modal.js` + `confirm-modal`

Semua halaman panel admin (superadmin & admin) pakai `@extends('layouts.admin')`,
jadi script sudah otomatis ada.

---

## 2. Cara Kerja (Alur)

### Buka modal

```html
<button data-modal-open="modal-create">Tambah Data</button>
```

`modal.js` mencari elemen `id="modal-create"`, menambah class `show`, lalu
mengambil focus ke field pertama.

### Edit per baris tabel

Tombol Edit membawa data baris lewat atribut `data-form` (JSON). Saat diklik,
`modal.js` mengisi semua field form di dalam modal dari JSON itu.

```php
@php
    $formData = [
        'nama' => $item->nama,
        'role' => $item->role,
    ];
@endphp

<button data-modal-open="modal-edit"
        data-action="{{ route('admin.items.update', $item) }}"
        data-form="{{ json_encode($formData) }}">Edit</button>
```

- `data-action` → mengganti `action` form supaya submit ke record yang benar
- `data-form` → mengisi field form dari data baris

### Tutup modal

Klik `[data-modal-close]`, klik area gelap di luar kartu, atau tombol `Esc`.
Tidak perlu nulis JS apa pun.

---

## 3. Langkah Tambah Modul Baru

Misal kamu mau bikin fitur **CRUD "Destinasi"**.

### Langkah 1 — Bikin partial field

Buat `resources/views/admin/destinations/_fields.blade.php`.
Isinya semua `<label>` + input + `@error`. Satu file ini dipakai 4 tempat
(modal Tambah, modal Edit, halaman create terpisah, halaman edit terpisah).

Pakai variabel `$editing` (record yang diedit, `null` saat tambah) dan
`$useOld` (tampilkan `old()` + pesan error):

```blade
@php
    $editing = $editing ?? null;
    $useOld = $useOld ?? true;

    // old() dulu (kalau form ini tadi gagal validasi), lalu data record
    $val = fn ($key, $default = null) => $useOld ? old($key, $default) : $default;
@endphp

<label class="full">
    Nama <span style="color: #dc2626">*</span>
    <input name="nama" value="{{ $val('nama', $editing?->nama) }}" required>
    @if ($useOld)
        @error('nama')<div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>
```

> **Kenapa `$useOld`?** Karena satu halaman punya 2 form (Tambah & Edit).
> `old()` hanya boleh tampil di form yang tadi benar-benar disubmit.
> Nilainya diisi dari `request('modal')`, lihat langkah 3.

### Langkah 2 — Taruh modal di halaman index

Di `resources/views/admin/destinations/index.blade.php`, setelah `</table>`:

```blade
{{-- ===== Modal Tambah ===== --}}
<x-modal id="modal-create" title="Tambah Destinasi" :wide="true"
    :auto-open="request('modal') === 'create'">
    <form method="POST" action="{{ route('admin.destinations.store') }}">
        @csrf
        {{-- penanda asal submit: kalau gagal validasi, redirect balik ke
             ?modal=create supaya modal ini tampil lagi --}}
        <input type="hidden" name="modal" value="create">

        <div class="form-grid">
            @include('admin.destinations._fields', [
                'editing' => null,
                'useOld' => request('modal') === 'create',
            ])
        </div>

        <div class="modal-actions">
            <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-modal>

{{-- ===== Modal Edit ===== --}}
<x-modal id="modal-edit" title="Edit Destinasi" :wide="true"
    :auto-open="request('modal') === 'edit' && $editing !== null">
    {{-- action diisi JS saat tombol Edit diklik; setelah gagal validasi
         action diisi server dari $editing --}}
    <form method="POST" action="{{ $editing ? route('admin.destinations.update', $editing) : '' }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="modal" value="edit">

        <div class="form-grid">
            @include('admin.destinations._fields', [
                'editing' => $editing,
                'useOld' => request('modal') === 'edit',
            ])
        </div>

        <div class="modal-actions">
            <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</x-modal>
```

Tombol pembuka di atas halaman:

```blade
{{-- input lewat modal --}}
<button type="button" class="btn btn-primary" data-modal-open="modal-create">+ Tambah Data</button>
```

### Langkah 3 — Controller: tangani validasi gagal

`$editing` diambil dari query `?modal=edit&...`. Balikkan ke index dengan
`redirectModalBack()` supaya modal terbuka lagi dan error tampil di dalamnya.

```php
public function index(Request $request): View
{
    // ... query data seperti biasa ...

    // modal Edit: ?modal=edit&item={id} dari redirect gagal validasi
    $editing = null;
    if ($request->query('modal') === 'edit') {
        $editing = Destination::find($request->query('item'));
    }

    return view('admin.destinations.index', [
        'items' => $items,
        'editing' => $editing,
    ]);
}

public function store(Request $request)
{
    try {
        $data = $request->validate([ /* rules + pesan error */ ]);
    } catch (ValidationException $e) {
        return $this->redirectModalBack($request, $e, 'admin.destinations.index');
    }

    Destination::create($data);

    return redirect()
        ->route('admin.destinations.index')
        ->with('success', 'Destinasi berhasil ditambahkan.');
}

public function update(Request $request, Destination $item)
{
    try {
        $data = $request->validate([ /* rules + pesan error */ ]);
    } catch (ValidationException $e) {
        return $this->redirectModalBack(
            $request, $e, 'admin.destinations.index', ['item' => $item->id]
        );
    }

    $item->update($data);

    return redirect()
        ->route('admin.destinations.index')
        ->with('success', 'Destinasi berhasil diperbarui.');
}
```

Catatan `redirectModalBack($request, $e, $routeIndex, $extra)`:

- Input `password` & `password_confirmation` sengaja **tidak** ikut diflash
- Kalau submit datang dari halaman create/edit terpisah (tanpa input `modal`),
  error tetap redirect back seperti biasa
- `$extra` untuk bawa parameter route tambahan, mis. `['item' => $id]`

### Langkah 4 — Hapus: pakai modal konfirmasi global

Modal konfirmasi sudah ada di layout, **tidak perlu bikin baru**.
Tinggal tempel atribut di tombol submit:

```blade
<form method="POST" action="{{ route('admin.destinations.destroy', $item) }}" style="display: inline">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-danger"
        data-modal-open="modal-confirm"
        data-confirm="Yakin hapus destinasi {{ $item->nama }}?">Hapus</button>
</form>
```

- `data-confirm` → pesan yang tampil di modal
- `data-confirm-label` → ganti teks tombol, default `"Ya, Hapus"`
- Tombol "Ya" akan menjalankan form yang punya tombol tadi

Begitu juga buat logout (sudah dipakai di `layouts/admin` & `layouts/app`).

### Langkah 5 — (Opsional) Foto berpreview

Di layout admin `foto-preview.js` sudah terpasang. Tinggal tambah 2 atribut:

```blade
<input type="file" name="foto" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" data-foto-input>
<div class="foto-preview" data-foto-preview hidden>
    <img alt="Pratinjau foto">
</div>
```

Untuk modal Edit, kirim URL foto lama lewat `data-form`:

```php
'foto_url' => $item->foto_url,   // "" kalau tidak ada foto
```

`modal.js` akan mengisi `src` `<img>` dari `foto_url`.

---

## 4. Cheat Sheet Atribut

### Pembuka / penutup

| Atribut | Fungsi |
|---------|--------|
| `data-modal-open="id-modal"` | Buka modal |
| `data-modal-close` | Tutup modal |
| `data-modal-auto-open` | Auto-buka saat halaman dimuat (dipakai `:auto-open`) |

### Isi form otomatis

| Atribut | Fungsi |
|---------|--------|
| `data-form='{...}'` | Isi field form dari JSON (dipakai tombol Edit) |
| `data-action="/url"` | Ganti action form |
| `data-show-when="field=nilai"` | Tampilkan elemen hanya kalau `data-form` membawa nilai itu |

Contoh `data-show-when` — opsi "hapus foto" hanya muncul untuk baris yang
fotonya ada:

```php
'has_foto' => $item->foto_url ? 1 : 0,
```

```blade
<div class="full" data-show-when="has_foto=1" @unless($hasFoto) hidden @endunless>
    <input type="checkbox" name="hapus_foto" value="1"> Hapus foto saat ini
</div>
```

### Modal konfirmasi

| Atribut | Fungsi |
|---------|--------|
| `data-confirm="Pesan"` | Pesan konfirmasi |
| `data-confirm-label="Teks"` | Teks tombol (default "Ya, Hapus") |
| `data-confirm-submit` | (di dalam modal) tombol yang menjalankan form |

### Properti `<x-modal>`

| Properti | Fungsi |
|----------|--------|
| `id` | Wajib, unik per halaman |
| `title` | Judul di kepala modal |
| `wide` | `true` = kartu lebar 760px, untuk form banyak field |
| `auto-open` | `true` = langsung terbuka saat halaman dimuat |

---

## 5. Checklist Sebelum Commit

- [ ] Partial `_fields.blade.php` sudah dibuat, dipakai modal & halaman terpisah
- [ ] Input `<input type="hidden" name="modal" value="create|edit">` ada di form
- [ ] `useOld` diisi `request('modal') === '...'`
- [ ] Controller `store`/`update` bungkus validasi dengan `try/catch` +
      `redirectModalBack()`
- [ ] `index()` membaca `$editing` dari `?modal=edit`
- [ ] Tombol Edit pakai `data-modal-open` + `data-action` + `data-form`
- [ ] Hapus pakai `data-modal-open="modal-confirm"` + `data-confirm`
- [ ] Halaman create/edit terpisah masih jalan (link lama jangan dihapus)
- [ ] `php artisan test` lolos

---

## 6. Troubleshooting

**Modal tidak terbuka saat diklik**
Cek id-nya cocok antara `data-modal-open` dan `<x-modal id="...">`.
Pastikan `modal.js` ter-load (buka DevTools → Elements → cari `modal.js`).

**Error validasi tidak muncul di modal**
Cek input `name="modal"` ada di form, dan `catch` di controller memanggil
`redirectModalBack()`.

**Field tidak terisi saat klik Edit**
`data-form` harus JSON valid. Cek di DevTools → Elements, atribut `data-form`
harus ter-escape dengan benar (pakai `json_encode()` di Blade).

**Form submit ke URL kosong (404/405)**
Tombol Edit tidak membawa `data-action`, jadi action form masih `""`.
Pastikan atribut `data-action="{{ route('...update', $row) }}"` terisi.

**Dua form saling tampilin `old()`**
`useOld` salah. Yang benar: `'useOld' => request('modal') === 'create'`
di form Tambah, dan `request('modal') === 'edit'` di form Edit.
