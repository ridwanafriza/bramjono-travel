<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Bukti pelunasan sisa DP. Satu booking bisa punya beberapa baris
 * (submit, ditolak, submit lagi) — yang terbaru yang berlaku.
 */
class Pelunasan extends Model
{
    protected $table = 'tr_pelunasan';

    /**
     * status dan alasan_penolakan sengaja TIDAK fillable: keduanya hanya
     * di-set eksplisit oleh customer (status awal menunggu_verifikasi) dan
     * admin saat verifikasi/penolakan. Mencegah status "disetujui" palsu
     * lewat mass assignment.
     */
    protected $fillable = [
        'booking_id',
        'nominal_bayar',
        'bukti_transfer',
    ];

    protected $casts = [
        'nominal_bayar' => 'decimal:2',
    ];

    public const STATUS_LABELS = [
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'disetujui' => 'success',
            'ditolak' => 'danger',
            default => 'pending',
        };
    }
}
