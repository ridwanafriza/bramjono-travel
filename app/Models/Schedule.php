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
}
