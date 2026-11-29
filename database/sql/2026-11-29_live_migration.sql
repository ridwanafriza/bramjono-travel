-- =============================================================================
-- Bramjono Travel — migrasi LIVE 2026-11-29
--
-- Dijalankan ke database produksi `db_transwisata` SETELAH backup.
-- Skrip ini adalah versi live dari database/sql/2026-11-29_schema_hardening.sql
-- (yang sudah diuji di sandbox `db_transwisata_test`).
--
-- URUTAN WAJIB:
--   1. Backup            : mysqldump db_transwisata > backup.sql
--   2. Jalankan BAGIAN A (DDL aditif + perbaikan data + constraint)
--   3. Jalankan BAGIAN B (rename timestamp + longgarkan kolom legacy)
--   4. Deploy kode Fase 6 (sudah siap di repo)
--   5. Jalankan BAGIAN C (hapus kolom legacy)
--
-- BAGIAN B harus sebelum deploy: kode baru menulis `updated_at` dan tidak lagi
-- mengisi kolom legacy NOT NULL.
-- BAGIAN C harus sesudah deploy: kode lama masih menulis kolom legacy.
--
-- Catatan: server adalah MariaDB 10.4, jadi `ADD COLUMN IF NOT EXISTS` didukung.
-- =============================================================================

-- -----------------------------------------------------------------------------
-- BAGIAN A
-- -----------------------------------------------------------------------------

-- A1. Kolom yang dipakai kode tetapi belum ada di live
ALTER TABLE `tr_custom_requests`
  ADD COLUMN IF NOT EXISTS `alasan_penolakan` TEXT NULL AFTER `status`;

ALTER TABLE `tr_bookings`
  ADD COLUMN IF NOT EXISTS `catatan` VARCHAR(500) NULL AFTER `email_pemesan`;

ALTER TABLE `ms_users`
  ADD COLUMN IF NOT EXISTS `remember_token` VARCHAR(100) NULL AFTER `password`;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` VARCHAR(150) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- A2. DB-01: booking yatim (live: id=12 -> paket 2 & jadwal 4 sudah tidak ada).
-- Diarsipkan dulu supaya bukti transaksi tidak hilang.
CREATE TABLE IF NOT EXISTS `tr_bookings_orphan` LIKE `tr_bookings`;
INSERT INTO `tr_bookings_orphan`
SELECT b.* FROM `tr_bookings` b
  LEFT JOIN `ms_travel_packages` p ON p.`id` = b.`package_id`
  LEFT JOIN `tr_schedules` s ON s.`id` = b.`schedule_id`
 WHERE p.`id` IS NULL OR s.`id` IS NULL;

DELETE b FROM `tr_bookings` b
  LEFT JOIN `ms_travel_packages` p ON p.`id` = b.`package_id`
  LEFT JOIN `tr_schedules` s ON s.`id` = b.`schedule_id`
 WHERE p.`id` IS NULL OR s.`id` IS NULL;

-- A3. DB-07: selaraskan kursi_terisi dengan sumber kebenaran (booking aktif).
-- Kolom ini dihapus di BAGIAN C; UPDATE ini hanya untuk masa transisi.
UPDATE `tr_schedules` s
   SET s.`kursi_terisi` = COALESCE((
        SELECT SUM(b.`jumlah_peserta`)
          FROM `tr_bookings` b
         WHERE b.`schedule_id` = s.`id`
           AND b.`status_booking` IN ('menunggu_verifikasi', 'disetujui', 'selesai')
   ), 0);

UPDATE `tr_schedules`
   SET `status` = 'tersedia'
 WHERE `status` = 'penuh'
   AND `kursi_terisi` < `kuota_kursi`;

-- A4. DB-02/05/06/10: constraint relasi
ALTER TABLE `tr_schedules`
  ADD UNIQUE KEY `uniq_schedule_package` (`id`, `package_id`);

-- CASCADE inilah yang menghapus jadwal 4 saat paket 2 dihapus (asal booking yatim)
ALTER TABLE `tr_schedules` DROP FOREIGN KEY `fk_tr_schedules_package`;
ALTER TABLE `tr_schedules`
  ADD CONSTRAINT `fk_tr_schedules_package`
      FOREIGN KEY (`package_id`) REFERENCES `ms_travel_packages` (`id`)
      ON DELETE RESTRICT ON UPDATE RESTRICT;

ALTER TABLE `tr_bookings`
  ADD KEY `idx_bookings_schedule_package` (`schedule_id`, `package_id`),
  ADD KEY `idx_bookings_user_created` (`user_id`, `created_at`),
  ADD KEY `idx_bookings_schedule_status` (`schedule_id`, `status_booking`);

ALTER TABLE `tr_bookings`
  ADD CONSTRAINT `fk_bookings_user`
      FOREIGN KEY (`user_id`) REFERENCES `ms_users` (`id`)
      ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_bookings_package`
      FOREIGN KEY (`package_id`) REFERENCES `ms_travel_packages` (`id`)
      ON DELETE RESTRICT ON UPDATE RESTRICT;

-- DB-06: paket dan jadwal harus milik paket yang sama, dijaga database
ALTER TABLE `tr_bookings`
  ADD CONSTRAINT `fk_bookings_schedule_package`
      FOREIGN KEY (`schedule_id`, `package_id`) REFERENCES `tr_schedules` (`id`, `package_id`)
      ON DELETE RESTRICT ON UPDATE RESTRICT;

ALTER TABLE `tr_pelunasan`
  ADD CONSTRAINT `fk_pelunasan_booking`
      FOREIGN KEY (`booking_id`) REFERENCES `tr_bookings` (`id`)
      ON DELETE RESTRICT ON UPDATE RESTRICT;

ALTER TABLE `ms_travel_packages`
  ADD CONSTRAINT `fk_packages_vehicle`
      FOREIGN KEY (`vehicle_id`) REFERENCES `ms_vehicles` (`id`)
      ON DELETE RESTRICT ON UPDATE RESTRICT;

ALTER TABLE `ms_users`
  ADD UNIQUE KEY `uniq_phone` (`phone`);

-- -----------------------------------------------------------------------------
-- BAGIAN B — sebelum deploy kode
-- -----------------------------------------------------------------------------

-- DB-08: konvensi Laravel. Semua nilai lama NULL, tidak ada data hilang.
ALTER TABLE `tr_bookings`
  CHANGE COLUMN `update_at` `updated_at` TIMESTAMP NULL DEFAULT NULL;

-- Kode baru tidak mengisi kolom legacy; longgarkan dulu supaya kode lama
-- (yang masih mengisinya) tetap jalan selama masa transisi.
ALTER TABLE `tr_bookings`
  MODIFY COLUMN `ms_users_id_users` INT NULL,
  MODIFY COLUMN `tr_schedules_package_id` INT NULL;

-- =============================================================================
-- STOP. Deploy kode Fase 6, lalu jalankan BAGIAN C.
-- =============================================================================

-- -----------------------------------------------------------------------------
-- BAGIAN C — sesudah deploy kode
-- -----------------------------------------------------------------------------

-- ALTER TABLE `tr_bookings`
--   DROP FOREIGN KEY `fk_tr_bookings_ms_users`,
--   DROP COLUMN `ms_users_id_users`,
--   DROP COLUMN `tr_schedules_package_id`,
--   DROP COLUMN `tr_bookingscol`;
--
-- ALTER TABLE `tr_schedules` DROP COLUMN `kursi_terisi`;
--
-- Verifikasi:
--   SELECT COUNT(*) FROM tr_bookings b
--     LEFT JOIN ms_travel_packages p ON p.id=b.package_id
--     LEFT JOIN tr_schedules s ON s.id=b.schedule_id
--    WHERE p.id IS NULL OR s.id IS NULL;   -- harus 0
--
--   SELECT TABLE_NAME, CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
--    WHERE TABLE_SCHEMA='db_transwisata' AND REFERENCED_TABLE_NAME IS NOT NULL;
--   -- harus 10 baris (11 sebelum kolom legacy dihapus)
