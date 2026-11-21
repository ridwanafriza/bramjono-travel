-- Modul Kendaraan: tabel ms_vehicles + relasi vehicle_id pada paket.
-- Import manual lewat phpMyAdmin (bukan artisan migrate).
-- Statement 2 sekali jalan (kalau error "duplicate column" = sudah pernah).

-- 1. Tabel kendaraan (master data)
CREATE TABLE IF NOT EXISTS `ms_vehicles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `tipe` ENUM('Hiace','Elf','Bus Besar','Minibus','Lainnya') NOT NULL DEFAULT 'Lainnya',
  `kapasitas` INT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Kolom relasi di ms_travel_packages (nullable — paket boleh tanpa kendaraan)
ALTER TABLE `ms_travel_packages`
  ADD COLUMN `vehicle_id` BIGINT UNSIGNED NULL,
  ADD INDEX `ms_travel_packages_vehicle_id_index` (`vehicle_id`);

-- 3. Backfill: kendaraan unik (nama + tipe + kapasitas identik) jadi 1 baris.
--    Aman dijalankan berulang — hanya membaca paket yang belum punya vehicle_id.
--    COLLATE eksplisit: tabel legacy memakai utf8mb4_general_ci, tabel baru unicode_ci.
INSERT INTO `ms_vehicles` (`nama`, `tipe`, `kapasitas`, `created_at`, `updated_at`)
SELECT g.nama, g.tipe, g.kapasitas, NOW(), NOW()
FROM (
  SELECT MIN(TRIM(`nama_kendaraan`)) AS nama,
         COALESCE(NULLIF(`tipe_kendaraan`, ''), 'Lainnya') AS tipe,
         `kapasitas_kendaraan` AS kapasitas
  FROM `ms_travel_packages`
  WHERE `nama_kendaraan` IS NOT NULL AND TRIM(`nama_kendaraan`) <> ''
    AND `vehicle_id` IS NULL
  GROUP BY LOWER(TRIM(`nama_kendaraan`)),
           COALESCE(NULLIF(`tipe_kendaraan`, ''), 'Lainnya'),
           `kapasitas_kendaraan`
) g
WHERE NOT EXISTS (
  SELECT 1 FROM `ms_vehicles` v
  WHERE LOWER(TRIM(v.nama)) COLLATE utf8mb4_unicode_ci = LOWER(TRIM(g.nama))
    AND v.tipe COLLATE utf8mb4_unicode_ci = g.tipe
    AND (v.kapasitas <=> g.kapasitas)
);

-- 4. Tautkan paket ke kendaraannya
UPDATE `ms_travel_packages` p
JOIN `ms_vehicles` v
  ON LOWER(TRIM(v.nama)) = LOWER(TRIM(p.nama_kendaraan)) COLLATE utf8mb4_unicode_ci
 AND v.tipe = COALESCE(NULLIF(p.tipe_kendaraan, ''), 'Lainnya') COLLATE utf8mb4_unicode_ci
 AND (p.kapasitas_kendaraan <=> v.kapasitas)
SET p.vehicle_id = v.id
WHERE p.vehicle_id IS NULL
  AND p.nama_kendaraan IS NOT NULL AND TRIM(p.nama_kendaraan) <> '';

-- Catatan: kolom lama (nama_kendaraan, tipe_kendaraan, kapasitas_kendaraan)
-- dibiarkan sebagai data legacy — tidak ditulis lagi oleh aplikasi.
