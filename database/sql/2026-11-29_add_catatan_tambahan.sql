-- =============================================================================
-- Bramjono Travel — tambah kolom `catatan_tambahan` pada tr_bookings (2026-11-29)
--
-- Fitur: catatan tambahan dari customer saat pemesanan (form "Catatan Tambahan"
-- di halaman booking). Sebelumnya isian itu masuk ke kolom `catatan`; sekarang
-- pindah ke kolom sendiri `catatan_tambahan` supaya maknanya jelas dan `catatan`
-- lama tetap menyimpan data historis.
--
-- Dijalankan lewat phpMyAdmin / mysql CLI — BUKAN `php artisan migrate`
-- (Aturan Emas tim: struktur DB = diskusi tim + file SQL manual).
-- Aman dijalankan berulang.
--
-- Catatan kompatibilitas: produksi MariaDB 10.4 (mendukung ADD COLUMN IF
-- NOT EXISTS), lokal/CI bisa MySQL 8.x (tidak mendukung). Karena itu script
-- ini memakai pengecekan information_schema + prepared statement supaya
-- berjalan di keduanya.
-- =============================================================================

SET @ada = (
  SELECT COUNT(*)
    FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME   = 'tr_bookings'
     AND COLUMN_NAME  = 'catatan_tambahan'
);

SET @sql = IF(
  @ada = 0,
  'ALTER TABLE `tr_bookings` ADD COLUMN `catatan_tambahan` VARCHAR(500) NULL AFTER `catatan`',
  'SELECT ''catatan_tambahan sudah ada, tidak ada perubahan.'' AS hasil'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
