-- Reminder DP + Pelunasan — import manual lewat phpMyAdmin (bukan artisan migrate).
-- Isi: notifications (bell in-app) + tr_pelunasan (bukti pelunasan sisa DP).
-- Aman dijalankan berulang.

-- 1. Tabel notifikasi bawaan Laravel (channel "database")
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
  INDEX `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`, `notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel bukti pelunasan sisa DP (angsuran kedua)
--    booking_id pakai INT karena id tr_bookings di dump lama bertipe int
--    (MySQL menolak FK kalau tipenya beda — error 3780).
--    FK tidak dipasang di sini biar import selalu lancar. Kalau mau pasang:
--      ALTER TABLE tr_pelunasan MODIFY booking_id INT NOT NULL;
--      ALTER TABLE tr_pelunasan ADD CONSTRAINT tr_pelunasan_booking_id_foreign
--        FOREIGN KEY (booking_id) REFERENCES tr_bookings(id) ON DELETE CASCADE;
--    (samakan dulu tipe booking_id dengan id tr_bookings di DB itu)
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
  INDEX `tr_pelunasan_booking_id_index` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
