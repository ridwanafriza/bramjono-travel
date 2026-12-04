-- =============================================================================
-- Bramjono Travel — HAPUS tabel `tr_booking_peserta` (2026-12-04)
--
-- Fitur "Data Peserta" (nama + nomor kursi per peserta) dihapus dari aplikasi
-- karena tidak ada model/relasi yang memakainya. Tombol WhatsApp tetap ada.
--
-- Jalankan manual lewat phpMyAdmin / mysql CLI — BUKAN `php artisan migrate`.
-- AMAN dijalankan berulang (pakai DROP TABLE IF EXISTS).
--
-- Peringatan: ini MENGHAPUS PERMANEN semua baris nama/nomor kursi yang tersimpan.
-- Backup dulu kalau ragu:  mysqldump db_transwisata tr_booking_peserta > peserta.sql
-- =============================================================================

DROP TABLE IF EXISTS `tr_booking_peserta`;
