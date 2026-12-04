-- =============================================================================
-- Bramjono Travel — tabel konten About & Galeri (2026-12-03)
--
-- Fitur: admin/superadmin bisa CRUD konten halaman /tentang dan /galeri.
-- Jalankan manual lewat phpMyAdmin / mysql CLI — BUKAN `php artisan migrate`.
--
-- Cara pakai:
-- 1. Buka phpMyAdmin -> database db_transwisata -> tab SQL
-- 2. Paste seluruh isi file ini -> Go
-- 3. Tidak ada file contoh. Foto About/Galeri diunggah lewat menu admin
--    (tersimpan di storage/app/public/about & gallery).
-- =============================================================================

CREATE TABLE IF NOT EXISTS `ms_about_profiles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `hero_judul` varchar(255) NOT NULL,
  `hero_deskripsi` text DEFAULT NULL,
  `foto_hero` varchar(255) DEFAULT NULL,
  `tentang_judul` varchar(255) DEFAULT NULL,
  `tentang_deskripsi` text DEFAULT NULL,
  `foto_story` varchar(255) DEFAULT NULL,
  `tahun_berdiri` varchar(20) DEFAULT NULL,
  `jenis_usaha` varchar(100) DEFAULT NULL,
  `area_layanan` varchar(100) DEFAULT NULL,
  `status_usaha` varchar(50) DEFAULT NULL,
  `legalitas_nib` text DEFAULT NULL,
  `legalitas_izin` text DEFAULT NULL,
  `legalitas_alamat` text DEFAULT NULL,
  `nilai_judul` varchar(255) DEFAULT NULL,
  `nilai_deskripsi` text DEFAULT NULL,
  `nilai_poin` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `ms_gallery_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judul` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `kategori` enum('trip','custom','rental','review') NOT NULL DEFAULT 'trip',
  `foto` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `urutan` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ms_gallery_items_kategori_is_active_index` (`kategori`,`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tidak ada data contoh. Halaman /tentang dan /galeri sengaja dibiarkan
-- kosong sampai admin mengunggah konten lewat menu "Konten Website".
