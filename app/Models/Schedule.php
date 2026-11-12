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
        'kursi_terisi',
        'status',
    ];

    protected $casts = [
        'tanggal_berangkat' => 'date',
        'tanggal_pulang' => 'date',
        'kuota_kursi' => 'integer',
        'kursi_terisi' => 'integer',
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
