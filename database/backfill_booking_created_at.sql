-- Backfill created_at pada tr_bookings (data lama hasil import, semua NULL).
-- Import manual lewat phpMyAdmin (bukan artisan migrate).
--
-- Kenapa perlu: dashboard membaca created_at untuk grafik 6 bulan,
-- "Pemesanan Bulan Ini", dan "Pendapatan Bulan Ini". Kalau dibiarkan NULL
-- ketiganya selalu 0 walau booking-nya ada (donut tetap jalan karena
-- tidak pakai tanggal). Booking baru lewat aplikasi sudah diisi otomatis.
--
-- Tanggal disebar mundur dari hari ini (maks 170 hari / ~5,6 bulan) supaya
-- jatuh di dalam jendela grafik. Aman dijalankan berulang — hanya menyentuh
-- baris yang created_at-nya masih NULL.

UPDATE `tr_bookings` b
JOIN (
  SELECT MIN(`id`) AS min_id, MAX(`id`) AS max_id
  FROM `tr_bookings`
  WHERE `created_at` IS NULL
) m
SET b.`created_at` = DATE_SUB(
  NOW(),
  INTERVAL ROUND((b.`id` - m.min_id) * 170 / GREATEST(m.max_id - m.min_id, 1)) DAY
)
WHERE b.`created_at` IS NULL;

-- Catatan: kolom update_at (legacy, tanpa huruf 'd') juga kosong, tapi tidak
-- dibaca dashboard — dibiarkan saja agar perubahan data tetap minimal.
