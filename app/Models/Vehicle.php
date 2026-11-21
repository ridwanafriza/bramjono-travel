<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kendaraan sebagai data mandiri (ms_vehicles). Paket memakai kendaraan
 * lewat kolom vehicle_id — sebelumnya ketiga data ini menumpang di
 * ms_travel_packages.
 */
class Vehicle extends Model
{
    protected $table = 'ms_vehicles';

    protected $fillable = [
        'nama',
        'tipe',
        'kapasitas',
    ];

    protected $casts = [
        'kapasitas' => 'integer',
    ];

    public const TIPE_OPTIONS = [
        'Hiace',
        'Elf',
        'Bus Besar',
        'Minibus',
        'Lainnya',
    ];

    /** Paket yang memakai kendaraan ini. */
    public function packages(): HasMany
    {
        return $this->hasMany(TravelPackage::class, 'vehicle_id');
    }
}
