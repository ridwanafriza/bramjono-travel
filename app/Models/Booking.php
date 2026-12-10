<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    protected $table = 'tr_bookings';

    /**
     * Kolom di luar daftar ini TIDAK boleh diisi lewat mass assignment.
     *
     * status_booking, status_pembayaran, alasan_penolakan, dan whatsapp_sent_at
     * sengaja tidak ada di sini: nilainya hanya boleh di-set eksplisit oleh
     * controller/command (verify(), cancel(), AutoCompleteBooking, dll).
     * Dengan begitu request customer tidak bisa memalsukan status "lunas"
     * atau "disetujui" lewat field tambahan di form.
     */
    protected $fillable = [
        'user_id',
        'schedule_id',
        'package_id',
        'nama_pemesan',
        'no_hp_pemesan',
        'email_pemesan',
        'catatan',
        'catatan_tambahan',
        'jumlah_peserta',
        'total_harga',
        'bukti_transfer',
        'nominal_bayar',
    ];

    protected $casts = [
        'total_harga' => 'decimal:2',
        'nominal_bayar' => 'decimal:2',
        'whatsapp_sent_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(
            Schedule::class,
            'schedule_id'
        );
    }

    /** Bukti pelunasan sisa DP, urut terbaru dulu. */
    public function pelunasan(): HasMany
    {
        return $this->hasMany(Pelunasan::class, 'booking_id')->latest('id');
    }

    /** Kode pesanan tampilan: BRM-00001. */
    public function kode(): string
    {
        return 'BRM-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /** Sisa tagihan = total - yang sudah dibayar. Booking lunas = 0. */
    public function sisaPelunasan(): float
    {
        if ($this->status_pembayaran === 'lunas') {
            return 0.0;
        }

        return max(0, (float) $this->total_harga - (float) ($this->nominal_bayar ?? 0));
    }

    /**
     * Hari ke berangkat: 3 = H-3, 0 = hari H, negatif = sudah lewat.
     * Dihitung dari timestamp biar hasilnya bulat dan arahnya jelas.
     */
    public function hariKeberangkatan(): ?int
    {
        $berangkat = $this->schedule?->tanggal_berangkat;

        if (! $berangkat) {
            return null;
        }

        return (int) (($berangkat->copy()->startOfDay()->getTimestamp() - today()->getTimestamp()) / 86400);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(
            TravelPackage::class,
            'package_id'
        );
    }

    /**
     * Tipe pesanan untuk filter riwayat customer.
     *
     * Diambil dari kategori paketnya: booking yang punya jadwal ikut
     * kategori paket pada jadwalnya, booking langsung tanpa jadwal
     * (mis. paket custom) ikut kategori paketnya sendiri.
     *
     * Nilai: open_trip | paket_travel | custom_trip
     */
    public function getTipeAttribute(): string
    {
        $kategori = $this->schedule?->package->kategori
            ?? $this->package?->kategori;

        return match ($kategori) {
            'open_trip' => 'open_trip',
            'custom' => 'custom_trip',
            default => 'paket_travel',
        };
    }
}
