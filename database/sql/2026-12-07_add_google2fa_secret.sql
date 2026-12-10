-- =============================================================================
-- Bramjono Travel — kolom secret verifikasi dua faktor (2FA) pada ms_users (2026-12-07)
--
-- Fitur: admin & superadmin bisa mengaktifkan verifikasi dua faktor (kode 6 digit
-- dari Google Authenticator / Authy / sejenisnya). Kolom ini menyimpan TOTP
-- secret akun; NULL = 2FA belum aktif, jadi middleware RequireTwoFactor
-- melewatkan user tersebut tanpa diminta kode.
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
     AND TABLE_NAME   = 'ms_users'
     AND COLUMN_NAME  = 'google2fa_secret'
);

-- TEXT, bukan VARCHAR(64): nilai disimpan terenkripsi (cast
-- EncryptedOrPlaintext) dengan panjang payload ~228 karakter.
SET @sql = IF(
  @ada = 0,
  'ALTER TABLE `ms_users` ADD COLUMN `google2fa_secret` TEXT NULL',
  'SELECT ''google2fa_secret sudah ada, tidak ada perubahan.'' AS hasil'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
