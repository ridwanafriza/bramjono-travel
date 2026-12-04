-- =============================================================================
-- Bramjono Travel — batas atas estimasi harga Custom Travel (2026-12-04)
--
-- Dipakai paket kategori `custom` (custom trip & carter): harga_per_orang
-- menjadi harga mulai dari, kolom ini menjadi estimasi harga maksimum.
-- Paket non-custom tidak memakai kolom ini (diisi NULL oleh aplikasi).
--
-- Dijalankan manual lewat phpMyAdmin/mysql CLI — bukan `php artisan migrate`.
-- Aman dijalankan berulang (MariaDB mendukung ADD COLUMN IF NOT EXISTS).
-- =============================================================================

ALTER TABLE `ms_travel_packages`
  ADD COLUMN IF NOT EXISTS `harga_estimasi_max` DECIMAL(12,2) NULL
  AFTER `harga_per_orang`;