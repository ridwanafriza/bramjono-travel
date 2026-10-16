# Tutorial Setup — Bramjono Travel (Buat Teman)

Panduan lengkap buat clone project ini dan jalanin di laptop sendiri.
Ikuti langkahnya **urut**, jangan loncat-loncat.

> **PENTING:** Database project ini **dibuat MANUAL** lewat phpMyAdmin.
> **JANGAN PERNAH** jalanin `php artisan migrate` / `migrate:fresh` / `db:wipe`
> karena folder migration sengaja kosong — Laravel **tidak boleh** bikin tabel sendiri.

---

## 1. Prasyarat

Install dulu ini di laptop kamu:

| Kebutuhan | Versi minimum | Keterangan |
|---|---|---|
| PHP | **8.3+** | Ekstensi wajib aktif di `php.ini`: `pdo_mysql`, `mbstring`, `openssl`, `xml`, `ctype`, `tokenizer`, `fileinfo`, `zip`, `curl` |
| Composer | 2.x | [getcomposer.org](https://getcomposer.org) |
| Node.js | 20+ | npm ikut terpasang |
| MySQL / MariaDB | 5.7+ / 10.4+ | Lewat XAMPP, Laragon, atau native |

Cek versi:
```powershell
php -v
composer -V
node -v
mysql --version
```

---

## 2. Clone Repository

```powershell
git clone https://github.com/ridwanafriza/bramjono-travel.git
cd bramjono-travel
```

---

## 3. Install Dependencies (satu perintah)

```powershell
composer setup
```

Perintah ini otomatis menjalankan:
1. `composer install` — install semua package PHP (Laravel 13 + Filament 5)
2. bikin file `.env` dari `.env.example`
3. `php artisan key:generate` — bikin APP_KEY unik di laptop kamu
4. `npm install` — install package JS
5. `npm run build` — build aset Vite (CSS/JS)

Kalau `composer setup` gagal, jalankan manual satu-satu:
```powershell
composer install
copy .env.example .env
php artisan key:generate
npm install
npm run build
```

---

## 4. Siapkan Database (MANUAL)

Database `db_transwisata` + 4 tabel (`ms_users`, `ms_travel_packages`, `tr_schedules`, `tr_bookings`)
**harus kamu bikin sendiri** lewat phpMyAdmin. Pilih salah satu cara:

### Cara A — Minta file export ke tim kamu (paling aman)
Minta file `.sql` exportan dari `db_transwisata` (phpMyAdmin → pilih database → tab **Export** → Quick → format SQL → Go).

Lalu import di laptop kamu:
1. Buka `http://localhost/phpmyadmin`
2. **New** database → nama: `db_transwisata` → Create
3. Klik database tersebut → tab **Import** → Choose File → pilih file `.sql` → **Go**

Struktur tabel dijamin sama persis dengan punya tim.

### Cara B — Bikin tabel manual lewat SQL
1. Buka `http://localhost/phpmyadmin`
2. **New** database → nama: `db_transwisata`, collation: `utf8mb4_general_ci` → Create
3. Klik database tersebut → tab **SQL** → paste kode di bawah → **Go**

```sql
CREATE TABLE `ms_users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `role` enum('customer','administrator','superadmin') NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_users_UNIQUE` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `ms_travel_packages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_paket` varchar(150) NOT NULL,
  `kategori` enum('open_trip','custom') NOT NULL,
  `deskripsi` text,
  `tingkat_budget` int DEFAULT NULL,
  `opsi_makan` enum('include','exclude') DEFAULT NULL,
  `minimal_peserta` int DEFAULT NULL,
  `harga_per_orang` decimal(12,2) NOT NULL,
  `nama_kendaraan` varchar(100) DEFAULT NULL,
  `tipe_kendaraan` enum('Hiace','Elf','Bus Besar','Minibus','Lainnya') DEFAULT NULL,
  `kapasitas_kendaraan` int DEFAULT NULL,
  `nama_hotel` varchar(150) DEFAULT NULL,
  `kategori_hotel` int DEFAULT NULL,
  `is_active` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tr_schedules` (
  `package_id` int NOT NULL AUTO_INCREMENT,
  `id` int NOT NULL,
  `tanggal_berangkat` date NOT NULL,
  `tanggal_pulang` date NOT NULL,
  `kuota_kursi` int NOT NULL,
  `kursi_terisi` int DEFAULT NULL,
  `status` enum('tersedia','hampir_penuh','penuh','dibatalkan') DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `ms_travel_packages_id` int NOT NULL,
  PRIMARY KEY (`package_id`),
  KEY `fk_tr_schedules_ms_travel_packages1_idx` (`ms_travel_packages_id`),
  CONSTRAINT `fk_tr_schedules_ms_travel_packages1` FOREIGN KEY (`ms_travel_packages_id`) REFERENCES `ms_travel_packages` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tr_bookings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `package_id` int NOT NULL,
  `schedule_id` int NOT NULL,
  `nama_pemesan` varchar(150) NOT NULL,
  `no_hp_pemesan` varchar(20) NOT NULL,
  `email_pemesan` varchar(150) NOT NULL,
  `jumlah_peserta` int NOT NULL,
  `total_harga` decimal(12,2) NOT NULL,
  `status_pembayaran` enum('belum_dp','dp','lunas') DEFAULT NULL,
  `status_booking` enum('menunggu_verifikasi','disetujui','ditolak','dibatalkan','selesai') DEFAULT NULL,
  `whatsapp_sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `update_at` timestamp NULL DEFAULT NULL,
  `tr_bookingscol` varchar(45) DEFAULT NULL,
  `ms_users_id_users` int NOT NULL,
  `tr_schedules_package_id` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_tr_bookings_ms_users_idx` (`ms_users_id_users`),
  KEY `fk_tr_bookings_tr_schedules1_idx` (`tr_schedules_package_id`),
  CONSTRAINT `fk_tr_bookings_ms_users` FOREIGN KEY (`ms_users_id_users`) REFERENCES `ms_users` (`id`),
  CONSTRAINT `fk_tr_bookings_tr_schedules1` FOREIGN KEY (`tr_schedules_package_id`) REFERENCES `tr_schedules` (`package_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```

---

## 5. Cek Konfigurasi `.env`

File `.env` sudah dibikin otomatis di langkah 3. Pastikan bagian database seperti ini
(kalau XAMPP/Laragon default biasanya sudah cocok):

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_transwisata
DB_USERNAME=root
DB_PASSWORD=
```

- Pakai XAMPP/Laragon default → `root` + password kosong, biarin `DB_PASSWORD=` kosong.
- Password MySQL kamu ada isinya → tulis di `DB_PASSWORD`.
- Nama database beda → sesuaikan `DB_DATABASE`.

> **Aturan main `.env`:** file ini **jangan pernah di-commit / di-push / dibagikan**
> (berisi APP_KEY & kredensial). Selalu ada di `.gitignore`.

---

## 6. (Opsional) Bikin Akun Admin Panel

```powershell
php artisan db:seed --force
```

Ini bikin 1 akun admin panel Filament:

| Field | Value |
|---|---|
| Email | `admin@bramjono.test` |
| Password | `password` |

Seeder pakai `firstOrCreate`, jadi aman dijalankan berkali-kali (kalau akun sudah ada, dilewati).

---

## 7. Jalankan Aplikasi

```powershell
php artisan serve
```

Buka di browser:

| Halaman | URL |
|---|---|
| Website | http://localhost:8000 |
| Panel admin | http://localhost:8000/admin |
| Health check | http://localhost:8000/up |

Kalau butuh mode development (auto-reload CSS/JS), jalankan di terminal **kedua**:

```powershell
npm run dev
```

Stop server: `Ctrl + C`.

---

## Troubleshooting

| Error | Penyebab | Solusi |
|---|---|---|
| `Vite manifest not found` | Aset belum di-build | `npm install && npm run build` |
| `Table 'db_transwisata.xxx' doesn't exist` | Tabel belum ada / nama DB salah | Cek `DB_DATABASE` di `.env` + tabel sudah ke-import. **Jangan `migrate`** |
| `SQLSTATE[HY000] Access denied for user` | Username/password MySQL salah | Sesuaikan `DB_USERNAME` / `DB_PASSWORD` di `.env` |
| `Could not find driver` / `pdo_mysql` | Ekstensi PHP mati | Aktifkan `extension=pdo_mysql` di `php.ini`, restart Apache/PHP |
| `No application encryption key has been specified` | `.env` tanpa APP_KEY | `php artisan key:generate` |
| `Class "App\Models\User" not found` | Vendor belum terinstall | `composer install` |
| `Address already in use` (port 8000) | Port dipakai program lain | `php artisan serve --port=8080` |
| `composer` tidak dikenali | Composer belum terpasang | Install dari https://getcomposer.org |

---

## Catatan untuk Tim

- **Dilarang** menjalankan `php artisan migrate` (semua jenisnya). Database 100% manual.
- Kalau struktur database berubah, **update semua anggota tim** + jangan lupa commit kode yang sesuai.
- Kalau ada error setup yang belum tercantum di sini, lapor ke `ridwanafriza` / buka issue di repo.
