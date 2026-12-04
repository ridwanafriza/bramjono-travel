-- =============================================================================
-- Bramjono Travel — CATCH-UP SCHEMA (2026-12-04)
--
-- Untuk database teman yang sudah punya tabel dasar (ms_users,
-- ms_travel_packages, tr_schedules, tr_bookings, tr_custom_requests), tetapi
-- belum punya tabel/kolom fitur terbaru.
--
-- CARA PAKAI:
--   1. Backup dulu:  mysqldump db_transwisata > backup.sql
--   2. Buka phpMyAdmin -> pilih database -> tab SQL
--   3. Paste seluruh isi file ini -> Go
--
-- AMAN DIJALANKAN BERULANG:
--   - tabel baru memakai CREATE TABLE IF NOT EXISTS
--   - kolom baru dicek lewat information_schema + prepared statement
--   - TIDAK menghapus / mengubah data yang sudah ada
--
-- Tidak perlu `php artisan migrate`. Skrip ini tidak menulis nama database
-- (memakai DATABASE()), jadi bisa dipakai di db_transwisata atau database lain.
--
-- Catatan: FK (foreign key) sengaja tidak dipasang di tabel baru supaya impor
-- tidak gagal karena perbedaan tipe id antar-database. Relasi tetap jalan di
-- aplikasi (Eloquent).
-- =============================================================================


-- =============================================================================
-- BAGIAN 1 — TABEL BARU
-- =============================================================================

-- 1.1 Konten halaman /tentang (satu baris profil perusahaan)
CREATE TABLE IF NOT EXISTS `ms_about_profiles` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `hero_judul` VARCHAR(255) NOT NULL,
  `hero_deskripsi` TEXT NULL,
  `foto_hero` VARCHAR(255) NULL,
  `tentang_judul` VARCHAR(255) NULL,
  `tentang_deskripsi` TEXT NULL,
  `foto_story` VARCHAR(255) NULL,
  `tahun_berdiri` VARCHAR(20) NULL,
  `jenis_usaha` VARCHAR(100) NULL,
  `area_layanan` VARCHAR(100) NULL,
  `status_usaha` VARCHAR(50) NULL,
  `legalitas_nib` TEXT NULL,
  `legalitas_izin` TEXT NULL,
  `legalitas_alamat` TEXT NULL,
  `nilai_judul` VARCHAR(255) NULL,
  `nilai_deskripsi` TEXT NULL,
  `nilai_poin` TEXT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 1.2 Konten halaman /galeri (4 kategori)
CREATE TABLE IF NOT EXISTS `ms_gallery_items` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `judul` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT NULL,
  `kategori` ENUM('trip','custom','rental','review') NOT NULL DEFAULT 'trip',
  `foto` VARCHAR(255) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `urutan` INT(11) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ms_gallery_items_kategori_is_active_index` (`kategori`,`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 1.3 Master kendaraan
CREATE TABLE IF NOT EXISTS `ms_vehicles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `tipe` ENUM('Hiace','Elf','Bus Besar','Minibus','Lainnya') NOT NULL DEFAULT 'Lainnya',
  `kapasitas` INT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.4 Bukti pelunasan sisa DP
CREATE TABLE IF NOT EXISTS `tr_pelunasan` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` INT NOT NULL,
  `nominal_bayar` DECIMAL(12,2) NOT NULL,
  `bukti_transfer` VARCHAR(255) NOT NULL,
  `status` ENUM('menunggu_verifikasi','disetujui','ditolak') NOT NULL DEFAULT 'menunggu_verifikasi',
  `alasan_penolakan` TEXT NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tr_pelunasan_booking_id_index` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.5 Notifikasi in-app (bell)
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` CHAR(36) NOT NULL,
  `type` VARCHAR(255) NOT NULL,
  `notifiable_type` VARCHAR(255) NOT NULL,
  `notifiable_id` BIGINT UNSIGNED NOT NULL,
  `data` TEXT NOT NULL,
  `read_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 1.6 Broker reset password (bawaan Laravel)
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` VARCHAR(150) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- =============================================================================
-- BAGIAN 2 — KOLOM BARU (dicek dulu; aman diulang)
-- =============================================================================

-- 2.1 tr_bookings.catatan
SET @ada = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tr_bookings' AND COLUMN_NAME = 'catatan'
);
SET @sql = IF(@ada = 0,
  'ALTER TABLE `tr_bookings` ADD COLUMN `catatan` VARCHAR(500) NULL AFTER `email_pemesan`',
  'SELECT ''tr_bookings.catatan sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2.2 tr_bookings.catatan_tambahan
SET @ada = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tr_bookings' AND COLUMN_NAME = 'catatan_tambahan'
);
SET @sql = IF(@ada = 0,
  'ALTER TABLE `tr_bookings` ADD COLUMN `catatan_tambahan` VARCHAR(500) NULL AFTER `catatan`',
  'SELECT ''tr_bookings.catatan_tambahan sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2.3 tr_bookings.whatsapp_sent_at
SET @ada = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tr_bookings' AND COLUMN_NAME = 'whatsapp_sent_at'
);
SET @sql = IF(@ada = 0,
  'ALTER TABLE `tr_bookings` ADD COLUMN `whatsapp_sent_at` TIMESTAMP NULL DEFAULT NULL',
  'SELECT ''tr_bookings.whatsapp_sent_at sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2.4 tr_bookings.created_at (kalau dump lama belum punya)
SET @ada = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tr_bookings' AND COLUMN_NAME = 'created_at'
);
SET @sql = IF(@ada = 0,
  'ALTER TABLE `tr_bookings` ADD COLUMN `created_at` TIMESTAMP NULL DEFAULT NULL',
  'SELECT ''tr_bookings.created_at sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2.5 tr_bookings.updated_at
--     Dump lama memakai nama `update_at` (tanpa huruf d). Aplikasi membaca
--     `updated_at`, jadi kolom lama di-rename kalau perlu.
SET @ada_updated = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tr_bookings' AND COLUMN_NAME = 'updated_at'
);
SET @ada_update = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tr_bookings' AND COLUMN_NAME = 'update_at'
);
SET @sql = IF(@ada_updated = 0 AND @ada_update = 1,
  'ALTER TABLE `tr_bookings` CHANGE COLUMN `update_at` `updated_at` TIMESTAMP NULL DEFAULT NULL',
  IF(@ada_updated = 0 AND @ada_update = 0,
    'ALTER TABLE `tr_bookings` ADD COLUMN `updated_at` TIMESTAMP NULL DEFAULT NULL',
    'SELECT ''tr_bookings.updated_at sudah ada'' AS info'));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2.6 tr_custom_requests.alasan_penolakan
SET @ada = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tr_custom_requests' AND COLUMN_NAME = 'alasan_penolakan'
);
SET @sql = IF(@ada = 0,
  'ALTER TABLE `tr_custom_requests` ADD COLUMN `alasan_penolakan` TEXT NULL AFTER `status`',
  'SELECT ''tr_custom_requests.alasan_penolakan sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2.7 ms_users.remember_token
SET @ada = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ms_users' AND COLUMN_NAME = 'remember_token'
);
SET @sql = IF(@ada = 0,
  'ALTER TABLE `ms_users` ADD COLUMN `remember_token` VARCHAR(100) NULL AFTER `password`',
  'SELECT ''ms_users.remember_token sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2.8 ms_travel_packages.foto_destinasi
SET @ada = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ms_travel_packages' AND COLUMN_NAME = 'foto_destinasi'
);
SET @sql = IF(@ada = 0,
  'ALTER TABLE `ms_travel_packages` ADD COLUMN `foto_destinasi` VARCHAR(255) NULL AFTER `deskripsi`',
  'SELECT ''ms_travel_packages.foto_destinasi sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2.9 ms_travel_packages.vehicle_id + index
SET @ada = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ms_travel_packages' AND COLUMN_NAME = 'vehicle_id'
);
SET @sql = IF(@ada = 0,
  'ALTER TABLE `ms_travel_packages` ADD COLUMN `vehicle_id` BIGINT UNSIGNED NULL',
  'SELECT ''ms_travel_packages.vehicle_id sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @idx = (
  SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ms_travel_packages'
     AND INDEX_NAME = 'ms_travel_packages_vehicle_id_index'
);
SET @sql = IF(@idx = 0,
  'ALTER TABLE `ms_travel_packages` ADD INDEX `ms_travel_packages_vehicle_id_index` (`vehicle_id`)',
  'SELECT ''index vehicle_id sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2.10 ms_travel_packages.kategori — pastikan enum punya 'paket_travel'
SET @tipe = (
  SELECT COLUMN_TYPE FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ms_travel_packages' AND COLUMN_NAME = 'kategori'
);
SET @sql = IF(@tipe IS NOT NULL AND @tipe NOT LIKE '%paket_travel%',
  'ALTER TABLE `ms_travel_packages` MODIFY COLUMN `kategori` ENUM(''paket_travel'',''open_trip'',''custom'') NOT NULL',
  'SELECT ''ms_travel_packages.kategori sudah memuat paket_travel'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2.11 ms_travel_packages.harga_estimasi_max — batas atas estimasi Custom Travel
SET @ada = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ms_travel_packages' AND COLUMN_NAME = 'harga_estimasi_max'
);
SET @sql = IF(@ada = 0,
  'ALTER TABLE `ms_travel_packages` ADD COLUMN `harga_estimasi_max` DECIMAL(12,2) NULL AFTER `harga_per_orang`',
  'SELECT ''ms_travel_packages.harga_estimasi_max sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- =============================================================================
-- BAGIAN 3 — DATA AWAL (OPSIONAL)
-- =============================================================================
-- Tidak ada seed wajib. Halaman /tentang dan /galeri akan kosong sampai admin
-- menambahkan konten lewat menu "Konten Website" di panel admin.
--
-- Kalau ingin data contoh About/Galeri:
--   1. Pastikan file WebP ada di storage/app/public/about & gallery
--   2. Jalankan database/sql/2026-12-03_about_gallery.sql
--
-- Kalau ingin isi ms_vehicles otomatis dari kolom kendaraan lama:
--   Jalankan database/vehicles.sql
--
-- Selesai. Cek dengan:
--   SHOW TABLES LIKE 'ms_about_profiles';
--   SHOW TABLES LIKE 'ms_gallery_items';
