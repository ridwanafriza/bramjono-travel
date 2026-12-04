-- =============================================================================
-- Bramjono Travel — tabel konten About & Galeri (2026-12-03)
--
-- Fitur: admin/superadmin bisa CRUD konten halaman /tentang dan /galeri.
-- Jalankan manual lewat phpMyAdmin / mysql CLI — BUKAN `php artisan migrate`.
--
-- Cara pakai:
-- 1. Buka phpMyAdmin -> database db_transwisata -> tab SQL
-- 2. Paste seluruh isi file ini -> Go
-- 3. File WebP yang dirujuk di bawah ada di storage/app/public/about &
--    storage/app/public/gallery. Foto bisa diganti lewat menu admin.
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

-- Profil About awal (hanya kalau tabel masih kosong)
INSERT INTO `ms_about_profiles`
  (`hero_judul`, `hero_deskripsi`, `foto_hero`,
   `tentang_judul`, `tentang_deskripsi`, `foto_story`,
   `tahun_berdiri`, `jenis_usaha`, `area_layanan`, `status_usaha`,
   `legalitas_nib`, `legalitas_izin`, `legalitas_alamat`,
   `nilai_judul`, `nilai_deskripsi`, `nilai_poin`,
   `created_at`, `updated_at`)
SELECT
  'Perjalanan yang dimulai dari keinginan untuk bikin liburan lebih sederhana.',
  'Bramjono Transwisata hadir sebagai usaha perjalanan dan transportasi yang melayani open trip, perjalanan custom, dan sewa kendaraan.',
  'about/hero.webp',
  'Siapa Bramjono Transwisata?',
  'Bramjono Transwisata bergerak di bidang perjalanan wisata dan transportasi. Informasi perusahaan, layanan, dan legalitas ditempatkan dalam satu halaman agar calon pelanggan bisa mengenal usaha ini sebelum melakukan pemesanan.\n\nInformasi seperti tahun berdiri, jenis usaha, area layanan, alamat operasional, dan dokumen legalitas dapat dilihat dengan mudah di halaman ini.',
  'about/story.webp',
  '2020', 'Travel', 'Jawa', 'Aktif',
  'Nomor Induk Berusaha dapat dicantumkan di sini beserta nama badan/usaha yang terdaftar.',
  'Informasi izin atau sertifikasi terkait kegiatan perjalanan wisata dapat ditampilkan di sini.',
  'Alamat kantor, jam operasional, dan kontak resmi perusahaan dapat ditampilkan secara terbuka.',
  'Informasi yang jelas, perjalanan yang nyaman.',
  'Kami ingin website ini terasa seperti website usaha travel sungguhan: nggak terlalu ramai, tapi informasi penting tetap mudah dicari.',
  'Harga dan detail layanan mudah ditemukan\nCustomer bisa melihat dokumentasi perjalanan\nKontak perusahaan tersedia tanpa harus mencari-cari',
  NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `ms_about_profiles`);

-- Galeri awal (hanya kalau tabel masih kosong)
INSERT INTO `ms_gallery_items`
  (`judul`, `deskripsi`, `kategori`, `foto`, `is_active`, `urutan`, `created_at`, `updated_at`)
SELECT * FROM (
  SELECT 'Sunrise Bromo' AS judul, 'Perjalanan pagi menuju Bromo bersama rombongan.' AS deskripsi, 'trip' AS kategori, 'gallery/bromo.webp' AS foto, 1 AS is_active, 1 AS urutan, NOW() AS created_at, NOW() AS updated_at
  UNION ALL SELECT 'Jogja – Borobudur', 'Menikmati wisata budaya dan suasana pagi di Magelang.', 'trip', 'gallery/borobudur.webp', 1, 2, NOW(), NOW()
  UNION ALL SELECT 'Perjalanan bareng teman', 'Rute dan waktu disesuaikan dengan kebutuhan rombongan.', 'custom', 'gallery/rombongan.webp', 1, 3, NOW(), NOW()
  UNION ALL SELECT 'Kendaraan siap jalan', 'Armada untuk perjalanan keluarga maupun acara.', 'rental', 'gallery/kendaraan.webp', 1, 4, NOW(), NOW()
  UNION ALL SELECT 'Bali', 'Dokumentasi destinasi dan suasana perjalanan.', 'trip', 'gallery/bali.webp', 1, 5, NOW(), NOW()
  UNION ALL SELECT 'Perjalanan tetap nyaman', 'Contoh dokumentasi kendaraan saat perjalanan.', 'rental', 'gallery/van.webp', 1, 6, NOW(), NOW()
  UNION ALL SELECT 'Jogja malam hari', 'Rute wisata kota untuk rombongan yang ingin santai.', 'custom', 'gallery/malioboro.webp', 1, 7, NOW(), NOW()
  UNION ALL SELECT 'Adminnya enak diajak komunikasi.', '— Siti Aisyah, Custom Trip', 'review', 'gallery/testimoni.webp', 1, 8, NOW(), NOW()
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `ms_gallery_items`);
