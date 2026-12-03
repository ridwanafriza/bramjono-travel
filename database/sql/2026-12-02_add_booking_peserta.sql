-- =============================================================================
-- Bramjono Travel — tabel peserta per pesanan (2026-12-02)
--
-- Fitur: input nama & nomor kursi tiap peserta pada form pemesanan, lalu
-- ditampilkan di halaman Pesanan Saya, detail pesanan admin, dan invoice.
--
-- Dijalankan lewat phpMyAdmin / mysql CLI — BUKAN `php artisan migrate`
-- (Aturan Emas tim: struktur DB = diskusi tim + file SQL manual).
-- Aman dijalankan berulang (CREATE TABLE IF NOT EXISTS).
--
-- Catatan: kolom `whatsapp_sent_at` di tr_bookings SUDAH ada dan dipakai
-- tombol "Konfirmasi via WhatsApp"; tidak perlu ALTER.
-- =============================================================================

CREATE TABLE IF NOT EXISTS `tr_booking_peserta` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `booking_id` INT(11) NOT NULL,
  `nama` VARCHAR(150) NOT NULL,
  `nomor_kursi` VARCHAR(10) NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_peserta_booking` (`booking_id`),
  CONSTRAINT `fk_peserta_booking`
      FOREIGN KEY (`booking_id`) REFERENCES `tr_bookings` (`id`)
      ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
