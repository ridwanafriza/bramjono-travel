<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TravelPackage extends Model
{
    protected $table = 'ms_travel_packages';

    protected $fillable = [
        'nama_paket',
        'kategori',
        'deskripsi',
        'tingkat_budget',
        'opsi_makan',
        'minimal_peserta',
        'harga_per_orang',
        'vehicle_type',
        'vehicle_capacity',
        'hotel_name',
        'hotel_type',
        'is_active',
    ];

    protected $casts = [
        'harga_per_orang' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'package_id');
    }
}
