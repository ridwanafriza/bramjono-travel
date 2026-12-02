<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Schedule extends Model
{
    protected $table = 'tr_schedules';

    protected $fillable = [
        'package_id',
        // kolom legacy (tidak ada di migration) — hanya diisi bila ada di DB
        'ms_travel_packages_id',
        'tanggal_berangkat',
        'tanggal_pulang',
        'kuota_kursi',
        'status',
    ];

    protected $casts = [
        'tanggal_berangkat' => 'date',
        'tanggal_pulang' => 'date',
        'kuota_kursi' => 'integer',
    ];

    public function package(): BelongsTo
    {
        return $this->belongsTo(
            TravelPackage::class,
            'package_id'
        );
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(
            Booking::class,
            'schedule_id'
        );
    }

    /**
     * Kategori paket yang boleh punya jadwal (jadwal fix).
     * Custom Travel / Carter tidak memakai jadwal keberangkatan tetap.
     */
    public const KATEGORI_JADWAL = [
        'paket_travel',
        'open_trip',
    ];

    public const STATUS_LABELS = [
        'tersedia' => 'Tersedia',
        'hampir_penuh' => 'Hampir Penuh',
        'penuh' => 'Penuh',
        'dibatalkan' => 'Dibatalkan',
    ];

    /**
     * Porsi sisa kursi yang dianggap "hampir penuh".
     * Sisa <= 20% kuota (minimal 1 kursi) -> status hampir_penuh.
     */
    public const RASIO_HAMPIR_PENUH = 0.2;

    /**
     * Status booking yang MENAHAN kursi.
     *
     * Kursi dihitung begitu customer mengirim booking (belum diverifikasi)
     * supaya kuota tidak kehabisan saat banyak booking pending masuk.
     * Booking yang ditolak / dibatalkan otomatis melepas kursinya karena
     * tidak ada di daftar ini.
     */
    public const STATUS_MENAHAN_KURSI = [
        'menunggu_verifikasi',
        'disetujui',
        'selesai',
    ];

    public function getStatusLabelAttribute(): string
    {
        if (! $this->status) {
            return '-';
        }

        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    /**
     * Jumlah kursi yang terisi — DIHITUNG ULANG dari booking, bukan dari
     * kolom tr_schedules.kursi_terisi.
     *
     * Kolomnya memang ada di database, tapi tidak pernah diisi (selalu 0)
     * karena tidak ada form untuk mengisinya. Sumber kebenarannya adalah
     * tabel tr_bookings, jadi angkanya selalu sinkron dengan pemesanan
     * asli — termasuk saat customer membatalkan pesanan.
     *
     * Hasil di-cache per instance supaya satu model tidak query berkali-kali.
     * (Kalau nanti daftar jadwal sangat panjang, baru perlu eager-load.)
     */
    private ?int $kursiTerisiCache = null;

    public function getKursiTerisiAttribute($value): int
    {
        if ($this->kursiTerisiCache === null) {
            $this->kursiTerisiCache = $this->hitungKursiTerisi();
        }

        return $this->kursiTerisiCache;
    }

    /**
     * Total peserta dari booking yang masih menahan kursi.
     */
    public function hitungKursiTerisi(): int
    {
        return (int) $this->bookings()
            ->whereIn('status_booking', self::STATUS_MENAHAN_KURSI)
            ->sum('jumlah_peserta');
    }

    public function sisaKursi(): int
    {
        return max(0, (int) $this->kuota_kursi - $this->kursi_terisi);
    }

    /**
     * Sinkronkan kolom `status` jadwal dengan kenyataan di lapangan
     * (dihitung ulang dari booking yang masih menahan kursi).
     *
     * Aturan:
     * - sisa 0            -> penuh
     * - sisa <= 20% kuota -> hampir_penuh (minimal 1 kursi, dan sudah ada isi)
     * - selain itu        -> tersedia
     * - status "dibatalkan" TIDAK disentuh — itu keputusan manual admin.
     *
     * Dipanggil otomatis saat booking masuk / dibatalkan / ditolak / hangus,
     * saat admin ubah jadwal, dan oleh command schedule:sync-status.
     *
     * @return bool true kalau status benar-benar berubah
     */
    public function syncStatus(): bool
    {
        if ($this->status === 'dibatalkan') {
            return false;
        }

        // hitung segar (bukan cache) karena jumlah booking baru saja berubah
        $terisi = $this->hitungKursiTerisi();
        $this->kursiTerisiCache = $terisi;

        $kuota = (int) $this->kuota_kursi;
        $sisa = max(0, $kuota - $terisi);
        $ambangHampirPenuh = max(1, (int) ceil($kuota * self::RASIO_HAMPIR_PENUH));

        $status = match (true) {
            $sisa <= 0 && $kuota > 0 => 'penuh',
            $terisi > 0 && $sisa <= $ambangHampirPenuh => 'hampir_penuh',
            default => 'tersedia',
        };

        if ($this->status === $status) {
            return false;
        }

        // tulis hanya kolom status supaya tidak menimpa field lain
        static::whereKey($this->getKey())->update(['status' => $status]);
        $this->status = $status;

        return true;
    }

    /**
     * Badge CSS untuk status (pola .status.success / .pending / .danger).
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'tersedia' => 'success',
            'hampir_penuh' => 'pending',
            'penuh' => 'danger',
            'dibatalkan' => 'pending',
            default => 'pending',
        };
    }
}
