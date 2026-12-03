<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPeserta extends Model
{
    protected $table = 'tr_booking_peserta';

    protected $fillable = [
        'booking_id',
        'nama',
        'nomor_kursi',
    ];

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }
}
