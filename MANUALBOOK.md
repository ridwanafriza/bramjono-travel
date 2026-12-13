# MANUALBOOK SISTEM

## Bramjono Transwisata — Panduan Penggunaan Sistem

**Versi Dokumen:** 1.0
**Tanggal:** Desember 2026
**Cakupan:** Sisi Customer (website publik), Sisi Admin, dan Sisi Superadmin

---

## DAFTAR ISI

1. [Pendahuluan](#1-pendahuluan)
2. [Gambaran Umum Sistem](#2-gambaran-umum-sistem)
3. [Mengatur Akun: Daftar, Masuk, & Keamanan](#3-mengatur-akun-daftar-masuk--keamanan)
4. [PANDUAN CUSTOMER (Sisi Website)](#4-panduan-customer-sisi-website)
5. [PANDUAN ADMIN (Panel Administrator)](#5-panduan-admin-panel-administrator)
6. [PANDUAN SUPERADMIN (Panel Superadmin)](#6-panduan-superadmin-panel-superadmin)
7. [Tabel Referensi Status](#7-tabel-referensi-status)
8. [Notifikasi & Pengingat Otomatis](#8-notifikasi--pengingat-otomatis)
9. [Fitur yang Dinonaktifkan](#9-fitur-yang-dinonaktifkan)
10. [Tanya Jawab (FAQ) & Penanganan Masalah](#10-tanya-jawab-faq--penanganan-masalah)
11. [Lampiran: Alamat Halaman Penting](#11-lampiran-alamat-halaman-penting)

---

# 1. PENDAHULUAN

## 1.1 Tujuan Dokumen

Manualbook ini adalah panduan resmi penggunaan sistem **Bramjono Transwisata** — sistem pemesanan paket wisata berbasis web yang terdiri dari:

- **Website publik** untuk customer (jelajah paket, memesan, membayar, melihat riwayat).
- **Panel Admin** untuk staf administrator (verifikasi pemesanan, mengelola paket/jadwal/kendaraan).
- **Panel Superadmin** untuk pemilik sistem (semua fitur admin + manajemen pengguna & konten website).

Dokumen ini ditulis lengkap dan mandiri, sehingga dapat langsung dibagikan kepada client sebagai panduan operasional harian.

## 1. Cara Menggunakan Dokumen

- **Bagian 4** dibaca oleh customer (atau dibagikan sebagai panduan pemesanan).
- **Bagian 5** dibaca oleh staf admin.
- **Bagian 6** dibaca oleh superadmin/pemilik.
- **Bagian 7–11** adalah referensi bersama (arti status, jadwal pengingat, FAQ, daftar alamat halaman).

> **Catatan gambar:** bila dokumen ini dikonversi ke format laporan, sisipkan tangkapan layar (screenshot) pada penanda `[Gambar: ...]`.

## 1.3 Istilah

| Istilah | Arti |
|---|---|
| Paket | Produk wisata yang dijual (Paket Travel, Open Trip, Custom Travel) |
| Jadwal | Keberangkatan paket pada tanggal tertentu, punya kuota kursi |
| Booking / Pemesanan | Transaksi customer atas suatu paket, berkode `BRM-XXXXX` |
| DP | Uang muka 50% dari total harga |
| Pelunasan | Pembayaran sisa setelah DP |
| Bukti transfer | Foto/screenshot pembayaran yang diunggah customer |
| Verifikasi | Persetujuan admin atas pembayaran & pemesanan |
| Panel | Halaman admin/superadmin di balik login |

---

# 2. GAMBARAN UMUM SISTEM

## 2.1 Peran Pengguna (Role)

| Role | Akses | Keterangan |
|---|---|---|
| **Customer** | Website publik + halaman pesanan sendiri | Tidak masuk panel admin |
| **Administrator** | Panel Admin (`/admin`) | Verifikasi pesanan, kelola paket/jadwal/kendaraan |
| **Superadmin** | Panel Admin + Panel Superadmin (`/superadmin`) | Semua hak admin **plus** kelola pengguna dan konten website (About & Galeri) |

## 2.2 Alur Bisnis Secara Ringkas

```
Customer jelajah katalog
        │
        ▼
Pilih paket → isi form pemesanan → pilih Full / DP 50%
        │
        ▼
Unggah bukti transfer (via QRIS / transfer bank)
        │
        ▼
Status: MENUNGGU VERIFIKASI
        │
        ├── Admin VERIFIKASI ──► DISETUJUI
        │         │
        │         ├── (jika DP) Customer lunasi sisa sebelum H-2
        │         │         └── Admin verifikasi pelunasan
        │         │
        │         └── Setelah tanggal pulang ──► SELESAI
        │
        ├── Admin TOLAK (wajib isi alasan) ──► DITOLAK
        │
        └── Admin BATALKAN (wajib isi alasan) ──► DIBATALKAN
```

## 2.3 Aturan Penting yang Perlu Diketahui Semua Pihak

1. **Pelunasan DP paling lambat H-2** sebelum tanggal berangkat. Belum lunas di **H-1 → pesanan hangus otomatis** (kursi dilepas kembali, DP hangus).
2. **Customer tidak dapat membatalkan pesanan sendiri** — pembatalan hanya dilakukan admin/superadmin dengan alasan.
3. **Fitur Laporan dan Lupa/Reset Password saat ini dinonaktifkan** (lihat Bagian 9). Reset password dilakukan superadmin lewat menu Pengguna.
4. **Verifikasi 2FA** berlaku untuk admin & superadmin bila sudah diaktifkan.

---

# 3. MENGATUR AKUN: DAFTAR, MASUK, & KEAMANAN

## 3.1 Cara Mendaftar (Customer)

1. Buka website → klik tombol **Daftar** di menu (ikon garis tiga pada layar HP) atau buka halaman pendaftaran.
2. Isi form:
   - **Nama lengkap**
   - **Email**
   - **No. HP / WhatsApp**
   - **Password** — minimal 8 karakter, harus memuat **huruf dan angka**
   - **Ulangi password**
3. Klik **Daftar**.
4. Setelah berhasil, Anda diarahkan ke halaman **Dashboard** dalam status belum login → klik **Masuk** untuk masuk ke akun.

> **Catatan keamanan:** password ditolak bila terlalu lemah atau terdeteksi pernah bocor di kebocoran data publik. Gunakan kombinasi huruf + angka, contoh: `wisata2026`.

## 3.2 Cara Masuk (Login)

1. Klik tombol **Masuk** (di navbar, pojok kanan atas; pada HP tombol ini tampil langsung di sebelah ikon menu).
2. Isi **Email / No. WhatsApp** (salah satu saja boleh).
3. Isi **Password**.
4. Centang **Ingat saya** bila ingin tetap login di perangkat tersebut.
5. Klik **Masuk**.

**Gagal login?** Sistem membatasi **5 percobaan gagal per akun**. Tunggu beberapa menit lalu coba lagi, atau gunakan tombol lihat password (ikon mata) untuk memastikan tidak salah ketik.

## 3.3 Logout

Klik menu/ikon akun → **Keluar** (atau tombol **Keluar** di halaman Dashboard).

## 3.4 Mengganti Password

1. Masuk ke halaman **Profil**.
2. Di bagian ganti password, isi **password lama**, **password baru**, dan **konfirmasi password baru**.
3. Klik **Simpan**.

> Password lama wajib diketahui. Jika lupa, hubungi superadmin untuk direset.

## 3.5 Verifikasi Dua Faktor (2FA) — Admin & Superadmin

2FA hanya tersedia untuk **Administrator** dan **Superadmin** (customer tidak memilikinya).

**Mengaktifkan:**

1. Buka menu **Profil Saya** → kartu **Dua Faktor**, atau buka halaman pengaturan 2FA.
2. Buka aplikasi autentikator (Google Authenticator / Authy / dll.) di HP.
3. Pindai **QR code** yang tampil, atau masukkan **kode manual** secara manual.
4. Masukkan **kode 6 digit** hasil aplikasi autentikator untuk membuktikan pemindaian berhasil, lalu simpan.

**Saat login:** setelah password benar, sistem meminta **kode verifikasi** 6 digit dari aplikasi autentikator. Masukkan lalu klik **Verifikasi**.

**Menonaktifkan:** buka halaman yang sama, klik tombol matikan dan masukkan password akun.

> **Lupa / kehilangan autentikator?** Logout dulu, lalu hubungi superadmin untuk menyetel ulang 2FA akun Anda.

---

# 4. PANDUAN CUSTOMER (SISI WEBSITE)

## 4.1 Halaman Utama & Navigasi

| Tombol / Menu | Fungsi |
|---|---|
| Logo Bramjono | Kembali ke beranda |
| **Masuk** (tombol oranye di navbar) | Halaman login |
| **Daftar** (di dalam menu burger) | Halaman pendaftaran |
| Beranda, Katalog, About, Galeri, Kontak | Halaman informasi |
| 🔔 (lonceng) | Notifikasi |
| 👤 | Menu akun / profil |

**Di HP:** tombol **Masuk** tampil langsung di navbar; menu lain buka dengan menekan ikon **☰**.

## 4.2 Menjelajahi Katalog Paket

1. Buka menu **Katalog Paket** (atau `/paket`).
2. Gunakan **kolom pencarian** untuk mencari nama destinasi/paket.
3. Gunakan **filter kategori** untuk memilih:
   - **Paket Travel** — jadwal fix & harga tetap
   - **Open Trip** — berangkat bersama peserta lain
   - **Custom Travel** — dapat disesuaikan (Custom Trip & Carter)
4. Klik kartu paket untuk melihat detail.

Tersedia juga halaman kategori terpisah: **Open Trip**, **Paket Travel**, **Custom Travel**, dan **Carter**.

## 4.3 Detail Paket

Halaman detail menampilkan:

- **Deskripsi** paket
- **Fasilitas & Informasi**: kategori, harga per orang, hotel, opsi makan, minimal peserta, kendaraan, dll.
- **Jadwal Tersedia**: tanggal berangkat – pulang beserta sisa kursi
- Panel **Pesan Paket Ini** berisi:
  - **Pesan Sekarang** (customer yang sudah login)
  - **Login untuk Pemesanan** (belum login)
  - **Konsultasi via WhatsApp**
  - **Kembali ke Katalog**

> **Tanda jadwal:** sisa kursi **0** berarti jadwal penuh dan tidak bisa dipilih saat pemesanan.

## 4.4 Cara Memesan Paket (Langkah demi Langkah)

1. Dari detail paket, klik **Pesan Sekarang**.
2. Isi **Data Pemesan**:
   - **Nama Lengkap** (sesuai identitas) *
   - **No. WhatsApp** *
   - **Email** *
   - **Jumlah Peserta** * (minimal mengikuti ketentuan paket)
3. Pilih **Jadwal Keberangkatan** * (untuk Paket Travel & Open Trip) — pilihan menampilkan tanggal dan sisa kursi.
4. Pilih **Metode Pembayaran** *:
   - **Full (Lunas)** — bayar 100%
   - **DP 50%** — bayar separuh, sisanya dilunasi kemudian
5. Unggah **Bukti Transfer / Screenshot** * — format **JPG, PNG, atau WebP, maksimal 4 MB**.
6. Isi **Nominal yang Dibayar (Rp)** * — sesuai yang benar-benar ditransfer (panduan total harga tampil di bawah kolom).
7. Isi **Catatan Tambahan** (opsional).
8. Untuk melihat QRIS, klik tombol **Tunjukkan QRIS** pada panel ringkasan → scan → bisa klik **Download QRIS**.
9. Periksa **Ringkasan** di kolom kanan (harga per orang, jumlah peserta, total).
10. Klik **Kirim Pemesanan**.

**Setelah dikirim:** pemesanan berstatus **Menunggu Verifikasi** dan muncul di menu **Pesanan Saya** dengan kode `BRM-XXXXX`.

> **Untuk paket Custom Travel:** isian jadwal & pembayaran tidak ada; permintaan akan ditindaklanjuti oleh tim (lihat Bagian 4.7).

## 4.5 Pesanan Saya (Riwayat)

Buka menu **Pesanan Saya** (`/pesanan`).

**Kolom yang tampil:** Kode Pesanan, Tipe, Paket, Tanggal, Peserta, Total, Pembayaran, Status, Aksi.

**Filter:** pilih **Tipe Pesanan** (Semua / Open Trip / Paket Travel / Custom Trip) lalu klik **Terapkan**. Klik **Reset** untuk menampilkan semua.

**Aksi yang tersedia:**

| Tombol | Kondisi | Fungsi |
|---|---|---|
| 🎫 **Cetak Invoice** | Pesanan belum disetujui/selesai | Unduh invoice PDF |
| 🎫 **E-Ticket** | Status Disetujui / Selesai | Unduh e-tiket PDF |
| 💰 **Lunas Rp …** | DP, sudah disetujui, masih sebelum H-2 | Buka halaman pelunasan |
| 💬 **WhatsApp Admin** | Kecuali ditolak/dibatalkan | Chat admin (mencatat konfirmasi) |

Untuk pesanan **Ditolak / Dibatalkan**, alasan tampil di kolom Status.

## 4.6 Pelunasan DP (Penting!)

Jika memesan dengan metode **DP 50%**:

1. Buka **Pesanan Saya** → klik tombol **Lunas Rp …** (hanya tampil bila pemesanan sudah **Disetujui** dan masih sebelum batas).
2. Halaman pelunasan menampilkan **sisa yang harus dibayar**.
3. Bayar lewat QRIS/transfer, lalu **unggah bukti pelunasan**.
4. Klik **Kirim** → status menunggu verifikasi admin.

**Batas waktu ketat:**

| Waktu | Konsekuensi |
|---|---|
| **H-2 sebelum berangkat** | Batas akhir pelunasan |
| **H-1 (belum lunas)** | Pesanan **hangus otomatis** — kursi dilepas, DP hangus |
| Lewat tanggal berangkat | Tidak dapat melunasi |

> Sistem mengirim pengingat otomatis pada **H-3** dan **H-2**. Bayar lebih awal untuk menghindari kehabisan kursi.

## 4.7 Custom Trip & Carter

Buka halaman **Custom Travel**. Formulir **Ajukan Custom Trip / Carter** meminta:

- **Nama lengkap** *
- **No. WhatsApp** *
- **Jenis permintaan** (Custom Trip / Carter / Lainnya) *
- **Destinasi / Rute** * (contoh: Bromo, Malang, Jogja)
- **Tanggal berangkat** *
- **Jumlah peserta** *
- **Durasi** (contoh: 2 hari 1 malam / 12 jam)
- **Opsi makan**
- **Detail kebutuhan** — jenis kendaraan (Hiace/Elf/Bus), hotel, itinerary, jam keberangkatan, dll.

Klik **Kirim Permintaan** dan konfirmasi pada dialog. Permintaan tampil di **Pesanan Saya** dengan kode `CUS-XXXXX` dan diproses oleh admin (status: Menunggu → Diproses → Disetujui/Ditolak → Selesai).

> Halaman ini **wajib login**. Harga untuk custom bersifat estimasi dan akan dikonfirmasi tim.

## 4.8 Notifikasi

- Klik ikon **🔔** di navbar → daftar 6 notifikasi terbaru.
- Klik salah satu untuk membuka tautannya; klik **Tandai semua sudah dibaca** untuk menghapus tanda merah.
- Pusat notifikasi lengkap ada di `/notifikasi`.

**Jenis notifikasi:** pengingat pelunasan DP (H-3, H-2), pesanan hangus, pembayaran lunas, pelunasan ditolak, pesanan selesai, pesanan dibatalkan.

## 4.9 Profil

Buka **Profil** untuk:

- Mengubah **nama**, **email**, dan **no. WhatsApp**
- Mengganti **password** (lihat Bagian 3.4)

## 4.10 Halaman Dashboard

`/dashboard` menampilkan sapaan **"Halo, {nama}!"** dan tombol cepat: **Kelola Profil**, **Lihat Katalog Paket**, **Keluar**, serta akses ke panel bagi admin/superadmin.

---

# 5. PANDUAN ADMIN (PANEL ADMINISTRATOR)

**Alamat:** `/admin` — login menggunakan akun bereksesi **Administrator** atau **Superadmin**.

**Menu sidebar:**

| Grup | Menu |
|---|---|
| Utama | Dashboard |
| Operasional | Paket Wisata, Jadwal, Kendaraan |
| Konten Website | About, Galeri *(hanya Superadmin)* |
| Transaksi | Pemesanan |
| Sistem | Pengguna *(hanya Superadmin)* |
| Akses | Profil Saya, Lihat Website |

> Setelah login, bila 2FA aktif, Anda akan diminta **kode verifikasi** terlebih dahulu.

## 5.1 Dashboard

Menampilkan ringkasan operasional:

- **Grafik batang** pemesanan per periode (ubah periode lewat dropdown; pilihan tersimpan di alamat halaman).
- **Donut status pembayaran**: Belum Bayar / DP 50% / Lunas.
- Panel **antrean menunggu verifikasi**, **pelunasan DP**, **permintaan custom trip**, **jadwal segera**, dan **pemesanan terbaru**.

## 5.2 Pemesanan (Modul Verifikasi)

Buka menu **Pemesanan**.

### 5.2.1 Peringatan Pelunasan DP

Di bagian atas tampil banner merah **"⚠ Peringatan Pelunasan DP"** berisi daftar pesanan DP yang mendekati batas, lengkap dengan hitung mundur:

- `H-2 — batas hari ini`
- `H-1 — hangus hari ini`
- `LEWAT — siap hangus`
- `H-n` untuk jadwal yang masih jauh

Klik **Detail** pada baris untuk langsung memproses.

### 5.2.2 Mencari & Memfilter

Klik tombol **Filter** untuk membuka panel:

- **Status Booking**
- **Status Pembayaran**
- **Tanggal booking dari / sampai**

Gunakan **kolom pencarian** untuk mencari berdasarkan nama pemesan, email, atau no. HP. Badge pada tombol Filter menunjukkan jumlah filter aktif; klik **Reset** untuk menghapus semua filter. Tabel menampilkan 10 baris per halaman.

### 5.2.3 Melihat Detail

Klik **Detail** pada baris → modal terbuka berisi: kode pesanan, tanggal pemesanan, nama, no. WhatsApp (bisa diklik → WhatsApp), email, paket, jadwal, jumlah peserta, total, metode bayar, nominal dibayar, catatan, dan **pratinjau bukti transfer** (klik **Buka bukti asli** untuk versi penuh).

### 5.2.4 Aksi Verifikasi (status: Menunggu Verifikasi)

| Tombol | Syarat | Keterangan |
|---|---|---|
| **Verifikasi** | Sudah bayar **dan** bukti transfer terunggah | Menyetujui pesanan → status **Disetujui** |
| **Tolak** | Wajib isi **Alasan Penolakan** (maks 500 karakter) | Status **Ditolak**, alasan terlihat oleh customer |
| **Batalkan** | Wajib isi **Alasan Pembatalan** | Status **Dibatalkan**, kursi dikembalikan ke kuota |

**Peringatan merah** tampil bila verifikasi belum bisa dilakukan:
- *"customer belum melakukan pembayaran"* (status belum DP)
- *"customer belum mengunggah bukti transfer"*

Setiap aksi berbahaya memunculkan **dialog konfirmasi** — klik **Ya, Verifikasi** / **Ya, Tolak** / **Ya, Batalkan** untuk melanjutkan.

### 5.2.5 Aksi Setelah Disetujui

| Tombol | Keterangan |
|---|---|
| **Tandai Selesai** | Menyelesaikan pesanan secara manual (juga otomatis setelah tanggal pulang) |
| **Batalkan Pesanan** | Wajib isi alasan; kursi kembali ke kuota, customer menerima notifikasi |

### 5.2.6 Verifikasi Pelunasan DP

Saat customer mengunggah bukti pelunasan, pesanan tampil di antrean pelunasan. Buka detail lalu:

- **Verifikasi Pelunasan** → pembayaran berstatus **Lunas**
- **Tolak** → wajib isi alasan; customer menerima notifikasi dan bisa mengunggah ulang

## 5.3 Paket Wisata

Buka menu **Paket Wisata** untuk mengelola katalog.

**Aksi:** **+ Tambah Data**, tombol **Detail** (modal ringkasan + daftar jadwal), tombol **Edit**, dan tombol **Hapus** (dengan konfirmasi).

**Field form:**

| Field | Keterangan |
|---|---|
| Nama Paket * | Wajib |
| Kategori * | Paket Travel / Open Trip / Custom Travel |
| Harga per Orang / Harga Mulai Dari (Rp) * | Untuk custom, diisi harga "mulai dari" |
| Estimasi Harga Maksimum (Rp) | Khusus Custom Travel |
| Opsi Makan | Pilihan makanan |
| Minimal Peserta | Minimum peserta pesanan |
| Tingkat Budget | Level budget paket |
| Kendaraan | Pilih dari menu Kendaraan |
| Nama Hotel / Kategori Hotel (Bintang 1–5) | Informasi penginapan |
| Foto Destinasi | JPG/PNG/WebP, maks 4 MB — tampil di katalog customer |
| Deskripsi Paket | Isi detail penawaran |
| **Aktifkan paket ini** | Centang agar tampil di website |

**Mengganti/menghapus foto:** unggah foto baru (otomatis mengganti), atau centang **Hapus foto destinasi saat ini** lalu simpan.

> Pastikan data **Kendaraan** sudah ada (menu Kendaraan) sebelum dipilih di form paket.

## 5.4 Jadwal

Buka menu **Jadwal** untuk mengelola keberangkatan.

**Field form:**

| Field | Keterangan |
|---|---|
| Paket * | Pilih paket terkait |
| Tanggal Berangkat * | Tanggal mulai |
| Tanggal Pulang * | Tanggal kembali |
| Kuota Kursi * | Jumlah kursi tersedia |
| Status Jadwal * | Tersedia / Hampir Penuh / Penuh / Dibatalkan |

**Catatan:** jumlah **kursi terisi dihitung otomatis** dari pemesanan — tidak perlu diisi manual. Status jadwal juga diperbarui otomatis oleh sistem.

Di halaman ini juga tampil **permintaan Custom Trip / Carter** dari customer. Ubah statusnya melalui aksi yang tersedia: **Menunggu → Diproses → Disetujui / Ditolak → Selesai**.

## 5.5 Kendaraan

Buka menu **Kendaraan**.

- **Filter:** tipe, kapasitas minimal (kursi), dan pencarian.
- **Kolom:** Kendaraan, Tipe, Kapasitas, Dipakai oleh (paket terkait), Aksi.
- **+ Tambah Data** / **Edit** meminta: **Nama** (contoh: Hiace Commuter), **Tipe**, **Kapasitas** (jumlah kursi).
- **Hapus** hanya bisa bila kendaraan belum dipakai paket mana pun.

## 5.6 About & Galeri *(Hanya Superadmin)*

Menu **About** dan **Galeri** hanya tampil — dan hanya bisa diakses — oleh **Superadmin**. Administrator yang mencoba membuka URL-nya akan mendapat halaman **403 (akses ditolak)**.

- **About**: mengubah konten halaman Tentang.
- **Galeri**: **+ Tambah Foto**, **Edit**, dan **Hapus** foto galeri.

## 5.7 Profil Saya

- Ubah **nama**, **email**, **no. WhatsApp**.
- Ganti **password** (butuh password lama).
- Kartu **Dua Faktor** untuk mengaktifkan/menonaktifkan 2FA (Bagian 3.5).
- **Lihat Website** untuk kembali ke halaman publik.

---

# 6. PANDUAN SUPERADMIN (PANEL SUPERADMIN)

**Alamat:** `/superadmin` — khusus role **Superadmin**.

Superadmin memiliki **semua kemampuan admin** (Bagian 5) **plus**:

## 6.1 Dashboard Superadmin

Menampilkan ringkasan jumlah akun: **Total Pengguna**, **Customer**, **Administrator**, **Superadmin**, beserta statistik, KPI, dan panel pemesanan yang sama dengan dashboard admin.

## 6.2 Kelola Pengguna

Buka menu **Pengguna**.

### 6.2.1 Menambah Pengguna

1. Klik **+ Tambah Data**.
2. Isi: **Nama**, **No. WhatsApp**, **Email**, **Role** (Customer / Administrator / Superadmin), **Password**, **Ulangi Password**.
3. Klik **Simpan**.

> **Role hanya bisa dipilih saat menambah.** Peran tidak dapat diubah setelah akun dibuat.

### 6.2.2 Mengubah Data & Reset Password

1. Klik **Edit** pada baris.
2. Ubah nama, email, no. WhatsApp.
3. **Password Baru (opsional)** — biarkan kosong bila tidak diganti; isi bila ingin mereset password user tersebut.
4. Klik **Simpan**.

> **Ini juga cara reset password** customer/admin karena fitur "Lupa Password" dinonaktifkan.

**Aturan password:** minimal 8 karakter, memuat huruf dan angka.

### 6.2.3 Melihat Detail & Menghapus

- Klik **Detail** untuk melihat informasi lengkap akun.
- Klik **Hapus** lalu konfirmasi. **Proteksi aktif:** Anda **tidak bisa menghapus akun sendiri**, dan **superadmin terakhir** tidak bisa dihapus.

### 6.2.4 Mencari & Memfilter

Tersedia kolom pencarian serta filter baku (nama, email, role, dll.) dengan tombol **Reset**.

## 6.3 Konten Website (About & Galeri)

Akses dari menu **About** dan **Galeri** pada sidebar (prefix tetap `/admin/about` dan `/admin/gallery`, tetapi hanya role Superadmin yang diizinkan).

## 6.4 Profil & Keamanan Superadmin

Sama dengan profil admin: ubah data diri, ganti password, dan atur **2FA**. Mengaktifkan 2FA sangat disarankan untuk akun superadmin.

---

# 7. TABEL REFERENSI STATUS

## 7.1 Status Pemesanan (booking)

| Nilai | Tampilan | Arti |
|---|---|---|
| `menunggu_verifikasi` | **Menunggu Verifikasi** (kuning) | Menunggu pemeriksaan admin |
| `disetujui` | **Disetujui** (hijau) | Diterima; menunggu keberangkatan/pelunasan |
| `ditolak` | **Ditolak** (merah) | Ditolak admin — alasan tampil di kolom status |
| `dibatalkan` | **Dibatalkan** | Dibatalkan admin — kursi dikembalikan |
| `selesai` | **Selesai** (hijau) | Perjalanan selesai |

## 7.2 Status Pembayaran

| Nilai | Tampilan | Arti |
|---|---|---|
| `belum_dp` | **Belum Bayar** | Belum ada pembayaran tercatat |
| `dp` | **DP 50%** (oranye) | Dibayar sebagian; ada sisa pelunasan |
| `lunas` | **Lunas** (hijau) | Tidak ada sisa tagihan |

> Selama pemesanan masih **Menunggu Verifikasi**, kolom pembayaran menampilkan **"Menunggu Verifikasi"** terlebih dahulu — "Lunas" baru tampil setelah admin memeriksa.

## 7.3 Status Permintaan Custom Trip / Carter

**Menunggu → Diproses → Disetujui / Ditolak → Selesai**

## 7.4 Status Jadwal

**Tersedia → Hampir Penuh → Penuh** (dihitung otomatis dari kuota kursi), plus **Dibatalkan** bila diubah manual.

---

# 8. NOTIFIKASI & PENGINGAT OTOMATIS

## 8.1 Kanal Notifikasi

- **Lonceng in-app** di navbar customer & topbar admin (badge jumlah belum dibaca, maksimal tampil "9+").
- **Email** untuk jenis notifikasi tertentu.
- **Pesan WhatsApp** dilakukan manual oleh customer melalui tombol **WhatsApp Admin**.

## 8.2 Jadwal Otomatis Sistem

| Waktu | Tugas | Fungsi |
|---|---|---|
| 09.00 setiap hari | Pengingat DP | Kirim pengingat H-3 & H-2, penandaan hangus di H-1, pesanan kedaluwarsa (3 hari) |
| 00.05 setiap hari | Penyelesaian otomatis | Pesanan Disetujui → **Selesai** setelah tanggal pulang |
| 00.15 setiap hari | Sinkron status jadwal | Memperbarui Tersedia / Hampir Penuh / Penuh |
| 01.30 setiap hari | Backup database | File `.sql.gz`, disimpan 7 hari |

> Agar seluruh pengingat berjalan di server produksi, pastikan penjadwalan cron (`schedule:run`) aktif.

## 8.3 Pesan Toast

Konfirmasi sukses/gagal tampil sebagai notifikasi kecil (toast) di layar, mis. *"Berhasil disimpan"*, *"Gagal: ..."*.

---

# 9. FITUR YANG DINONAKTIFKAN

Fitur berikut **sengaja dimatikan** dan **tidak boleh ditulis/dijelaskan sebagai fitur aktif** kepada client. Kodenya masih disimpan agar bisa diaktifkan kembali.

| Fitur | Alasan | Alternatif |
|---|---|---|
| **Laporan** (cetak PDF/Excel) | Belum dipakai client | Data tetap bisa dilihat & difilter di menu Pemesanan |
| **Lupa / Reset Password** (link lewat email) | Konfigurasi email belum memakai server SMTP sungguhan — tautan reset berisiko bocor ke log | **Superadmin mereset password** lewat menu Pengguna |
| **Pembatalan pesanan oleh customer** | Dihapus agar pembatalan terkontrol | Customer hubungi admin via tombol **WhatsApp Admin** |
| **QR Code 2FA versi cetak** | — | Aktivasi via aplikasi autentikator (pindai QR di layar) |

---

# 10. TANYA JAWAB (FAQ) & PENANGANAN MASALAH

**Q: Saya sudah transfer tapi status masih "Menunggu Verifikasi".**
A: Normal. Admin memeriksa bukti transfer satu per satu. Pastikan bukti terunggah dan jelas (nominal, tanggal, penerima).

**Q: Tombol Verifikasi tidak ada di panel admin.**
A: Pastikan pemesanan berstatus *Menunggu Verifikasi*, **sudah ada pembayaran**, dan **bukti transfer sudah diunggah**. Peringatan merah di modal akan menyebabkan penyebabnya.

**Q: Saya lupa password.**
A: Hubungi **superadmin** untuk reset lewat menu Pengguna (fitur lupa password dinonaktifkan).

**Q: Saya kehilangan aplikasi autentikator (2FA).**
A: **Logout**, lalu minta superadmin menyetel ulang 2FA akun Anda. Anda tetap bisa logout karena halaman keluar tidak meminta kode 2FA.

**Q: Pesanan DP saya tiba-tiba hangus.**
A: Batas pelunasan adalah **H-2**; pada **H-1** sistem otomatis membatalkan dan melepas kursi. Lihat Bagian 4.6.

**Q: Kenapa foto paket tidak muncul?**
A: Pastikan foto sudah diunggah pada form paket (JPG/PNG/WebP, maks 4 MB) dan paket ditandai **aktif**.

**Q: Bisa batalkan pesanan sendiri?**
A: Tidak. Customer menghubungi admin via tombol **WhatsApp Admin**; pembatalan dilakukan admin dengan alasan.

**Q: Pesanan mana yang belum diproses?**
A: Cek banner **⚠ Peringatan Pelunasan DP** dan antrean **Menunggu Verifikasi** di Dashboard/Menu Pemesanan.

**Q: Tombol aksi terpotong di layar HP?**
A: Seluruh halaman sudah responsif; tabel dapat digeser ke samping. Gunakan layar minimal lebar 360 px.

---

# 11. LAMPIRAN: ALAMAT HALAMAN PENTING

## 11.1 Website Publik

| Halaman | Alamat |
|---|---|
| Beranda | `/` |
| Katalog Paket | `/paket` |
| Detail Paket | `/paket/{nama-paket}` |
| Open Trip | `/open-trip` |
| Paket Travel | `/paket-travel` |
| Custom Travel & Carter | `/custom-travel` |
| Carter | `/carter` |
| Tentang | `/tentang` |
| Galeri | `/galeri` |
| Login | `/login` |
| Daftar | `/register` |
| Dashboard | `/dashboard` |

## 11.2 Halaman Customer (wajib login)

| Halaman | Alamat |
|---|---|
| Profil | `/profile` |
| Pesanan Saya | `/pesanan` |
| Form Pemesanan | `/booking/{paket}` |
| Pelunasan DP | `/pesanan/{id}/pelunasan` |
| Invoice / E-Ticket | `/pesanan/{id}/invoice` |
| Pusat Notifikasi | `/notifikasi` |

## 11.3 Panel Admin (`/admin`)

| Menu | Alamat |
|---|---|
| Dashboard | `/admin` |
| Paket Wisata | `/admin/packages` |
| Jadwal | `/admin/schedules` |
| Kendaraan | `/admin/vehicles` |
| Pemesanan | `/admin/bookings` |
| About *(superadmin)* | `/admin/about` |
| Galeri *(superadmin)* | `/admin/gallery` |
| Profil | `/admin/profile` |
| Pengaturan 2FA | `/two-factor` |

## 11.4 Panel Superadmin (`/superadmin`)

| Menu | Alamat |
|---|---|
| Dashboard | `/superadmin` |
| Pengguna | `/superadmin/users` |
| Profil | `/superadmin/profile` |

---

## CATATAN PENUTUP

1. **Jangan pernah** menjalankan perintah penghapusan/migrasi database tanpa instruksi teknis — struktur database sistem ini dikelola terpisah.
2. Selalu gunakan **dialog konfirmasi** (batal jika ragu) pada aksi verifikasi, penolakan, pembatalan, dan penghapusan.
3. Perbarui **password** secara berkala dan **aktifkan 2FA** untuk akun admin/superadmin.
4. Dokumen ini mengikuti perilaku sistem per **Desember 2026**. Bila terdapat perubahan fitur, perbarui bagian terkait.

**— Akhir Dokumen —**
