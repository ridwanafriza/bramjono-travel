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

    public function getStatusLabelAttribute(): string
    {
        if (! $this->status) {
            return '-';
        }

        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function getKursiTerisiAttribute($value): int
    {
        return (int) ($value ?? 0);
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
