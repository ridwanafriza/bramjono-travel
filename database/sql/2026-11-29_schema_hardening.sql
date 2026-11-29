-- =============================================================================
-- Bramjono Travel — schema hardening 2026-11-29
--
-- Dijalankan ke database SANDBOX (db_transwisata_test). Untuk produksi pakai
-- database/sql/2026-11-29_live_migration.sql (urutan langkahnya berbeda).
-- Backup wajib sebelum menjalankan.
--
-- Urutan Fase 5 sengaja dua tahap:
--   5a longgarkan kolom legacy -> deploy kode -> 5b hapus kolom.
-- Menjalankan 5b sebelum kode terpasang membuat pembuatan booking error 500.
-- =============================================================================

-- -----------------------------------------------------------------------------
-- FASE 1 — kolom yang dipakai kode tetapi belum ada
-- -----------------------------------------------------------------------------

-- DB-03: tolak custom request menulis kolom ini
ALTER TABLE `tr_custom_requests`
  ADD COLUMN IF NOT EXISTS `alasan_penolakan` TEXT NULL AFTER `status`;

-- Catatan pemesan divalidasi & dikirim form, tetapi tidak punya kolom
ALTER TABLE `tr_bookings`
  ADD COLUMN IF NOT EXISTS `catatan` VARCHAR(500) NULL AFTER `email_pemesan`;

-- "Ingat saya" butuh kolom ini; AuthController melewatinya bila tidak ada
ALTER TABLE `ms_users`
  ADD COLUMN IF NOT EXISTS `remember_token` VARCHAR(100) NULL AFTER `password`;

-- Fitur lupa/reset password mati tanpa tabel ini (broker bawaan Laravel)
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` VARCHAR(150) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- FASE 4 — timestamp mengikuti konvensi Laravel (DB-08)
-- Model mematikan $timestamps karena kolomnya bernama update_at.
-- -----------------------------------------------------------------------------

ALTER TABLE `tr_bookings`
  CHANGE COLUMN `update_at` `updated_at` TIMESTAMP NULL DEFAULT NULL;

-- -----------------------------------------------------------------------------
-- FASE 2 — perbaikan data sebelum constraint dipasang
-- -----------------------------------------------------------------------------

-- DB-01: booking yang menunjuk paket/jadwal tidak ada.
-- Di sandbox dihapus. Di live: arsipkan ke tr_bookings_orphan lalu hapus.
DELETE b FROM `tr_bookings` b
  LEFT JOIN `ms_travel_packages` p ON p.`id` = b.`package_id`
  LEFT JOIN `tr_schedules` s ON s.`id` = b.`schedule_id`
 WHERE p.`id` IS NULL OR s.`id` IS NULL;

-- DB-07: selaraskan kolom kursi_terisi dengan sumber kebenaran (booking aktif).
-- Kolom ini dihapus di Fase 5b; UPDATE ini hanya menjaga konsistensi sementara.
UPDATE `tr_schedules` s
   SET s.`kursi_terisi` = COALESCE((
        SELECT SUM(b.`jumlah_peserta`)
          FROM `tr_bookings` b
         WHERE b.`schedule_id` = s.`id`
           AND b.`status_booking` IN ('menunggu_verifikasi', 'disetujui', 'selesai')
   ), 0);

-- Jadwal berstatus penuh padahal kursi masih tersedia
UPDATE `tr_schedules`
   SET `status` = 'tersedia'
 WHERE `status` = 'penuh'
   AND `kursi_terisi` < `kuota_kursi`;

-- -----------------------------------------------------------------------------
-- FASE 3 — constraint relasi (DB-02, DB-05, DB-06, DB-10)
-- -----------------------------------------------------------------------------

-- Jaminan pasangan jadwal-paket bisa dirujuk FK gabungan
ALTER TABLE `tr_schedules`
  ADD UNIQUE KEY `uniq_schedule_package` (`id`, `package_id`);

-- CASCADE inilah yang menghapus jadwal saat paketnya dihapus (asal booking yatim).
-- DROP dan ADD dipisah: MariaDB menolak nama FK yang sama dalam satu ALTER.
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

-- Login menerima no. HP, jadi nomor harus unik
ALTER TABLE `ms_users`
  ADD UNIQUE KEY `uniq_phone` (`phone`);

-- -----------------------------------------------------------------------------
-- FASE 5a — longgarkan kolom legacy (kode lama masih menulis kolom ini)
-- -----------------------------------------------------------------------------

ALTER TABLE `tr_bookings`
  MODIFY COLUMN `ms_users_id_users` INT NULL,
  MODIFY COLUMN `tr_schedules_package_id` INT NULL;

-- =============================================================================
-- STOP. Deploy kode Fase 6, jalankan test, baru lanjut FASE 5b.
-- =============================================================================

-- -----------------------------------------------------------------------------
-- FASE 5b — hapus kolom yang tidak lagi dipakai
-- -----------------------------------------------------------------------------
--
-- ALTER TABLE `tr_bookings`
--   DROP FOREIGN KEY `fk_tr_bookings_ms_users`,
--   DROP COLUMN `ms_users_id_users`,
--   DROP COLUMN `tr_schedules_package_id`,
--   DROP COLUMN `tr_bookingscol`;
--
-- ALTER TABLE `tr_schedules`
--   DROP COLUMN `kursi_terisi`;
--
-- Catatan: `whatsapp_sent_at` DIPERTAHANKAN sebagai tempat integrasi WhatsApp
-- yang belum dibangun. Kolom ini tidak dibaca kode saat ini.
