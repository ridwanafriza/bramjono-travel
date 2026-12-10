-- =============================================================================
-- Bramjono Travel — lebarkan kolom google2fa_secret ke TEXT (2026-12-10)
--
-- Alasan: mulai 2026-12-10 secret 2FA disimpan terenkripsi (cast
-- App\Casts\EncryptedOrPlaintext). Panjang payload enkripsi Laravel ~228
-- karakter, sedangkan kolom lama VARCHAR(64) -> error
-- "Data too long for column 'google2fa_secret'".
--
-- Dijalankan lewat phpMyAdmin / mysql CLI — BUKAN `php artisan migrate`
-- (Aturan Emas tim: struktur DB = diskusi tim + file SQL manual).
-- Aman dijalankan berulang.
-- =============================================================================

SET @ada = (
  SELECT COUNT(*)
    FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE()
     AND TABLE_NAME   = 'ms_users'
     AND COLUMN_NAME  = 'google2fa_secret'
);

SET @sql = IF(
  @ada = 0,
  'SELECT ''Kolom google2fa_secret belum ada — jalankan 2026-12-07_add_google2fa_secret.sql dulu.'' AS hasil',
  (
    SELECT IF(
      DATA_TYPE IN ('text', 'mediumtext', 'longtext'),
      'SELECT ''google2fa_secret sudah TEXT, tidak ada perubahan.'' AS hasil',
      'ALTER TABLE `ms_users` MODIFY COLUMN `google2fa_secret` TEXT NULL'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME   = 'ms_users'
      AND COLUMN_NAME  = 'google2fa_secret'
  )
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
