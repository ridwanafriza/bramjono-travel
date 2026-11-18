<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $table = 'tr_bookings';

    // Tabel tr_bookings di database asli menggunakan kolom 'update_at'
    // (tanpa huruf 'd'), bukan konvensi Laravel 'updated_at'.
    // Nonaktifkan timestamps otomatis agar Laravel tidak mencoba
    // menulis ke kolom 'updated_at' yang tidak ada.
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'ms_users_id_users',
        'schedule_id',
        'package_id',
        'tr_schedules_package_id',
        'nama_pemesan',
        'no_hp_pemesan',
        'email_pemesan',
        'jumlah_peserta',
        'total_harga',
        'status_pembayaran',
        'bukti_transfer',
        'nominal_bayar',
        'status_booking',
        'alasan_penolakan',
        'whatsapp_sent_at',
    ];

    protected $casts = [
        'total_harga' => 'decimal:2',
        'nominal_bayar' => 'decimal:2',
        'whatsapp_sent_at' => 'datetime',
        // timestamps dimatikan, jadi created_at di-cast manual supaya
        // bisa dipanggil ->format() di view.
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
