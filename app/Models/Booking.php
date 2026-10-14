<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $table = 'tr_bookings';

    protected $fillable = [
        'user_id',
        'schedule_id',
        'nama_pemesan',
        'no_hp_pemesan',
        'email_pemesan',
        'jumlah_peserta',
        'total_harga',
        'status_pembayaran',
        'status_booking',
        'whatsapp_sent_at',
    ];

    protected $casts = [
        'total_harga' => 'decimal:2',
        'whatsapp_sent_at' => 'datetime',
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
}
