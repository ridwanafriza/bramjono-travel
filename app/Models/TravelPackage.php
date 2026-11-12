<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class TravelPackage extends Model
{
    protected $table = 'ms_travel_packages';

    protected $fillable = [
        'nama_paket',
        'kategori',
        'deskripsi',
        'foto_destinasi',
        'tingkat_budget',
        'opsi_makan',
        'minimal_peserta',
        'harga_per_orang',
        'nama_kendaraan',
        'tipe_kendaraan',
        'kapasitas_kendaraan',
        'nama_hotel',
        'kategori_hotel',
        'is_active',
        'ms_users_id',
    ];

    protected $casts = [
        'harga_per_orang' => 'decimal:2',
        'is_active' => 'boolean',
        'tingkat_budget' => 'integer',
        'minimal_peserta' => 'integer',
        'kapasitas_kendaraan' => 'integer',
        'kategori_hotel' => 'integer',
    ];

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'package_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ms_users_id');
    }

    public const KATEGORI_LABELS = [
        'paket_travel' => 'Paket Travel',
        'open_trip' => 'Open Trip',
        'custom' => 'Custom Travel',
    ];

    public const OPSI_MAKAN_LABELS = [
        'include' => 'Include Makan',
        'exclude' => 'Exclude Makan',
    ];

    public const TIPE_KENDARAAN_OPTIONS = [
        'Hiace',
        'Elf',
        'Bus Besar',
        'Minibus',
        'Lainnya',
    ];

    /**
     * URL publik foto destinasi. Null kalau paket belum punya foto
     * (view katalog akan memakai gambar cadangan).
     */
    public function getFotoDestinasiUrlAttribute(): ?string
    {
        if (! $this->foto_destinasi) {
            return null;
        }

        return Storage::disk('public')->url($this->foto_destinasi);
    }

    public function getKategoriLabelAttribute(): string
    {
        return self::KATEGORI_LABELS[$this->kategori] ?? ucfirst(str_replace('_', ' ', $this->kategori));
    }

    public function getOpsiMakanLabelAttribute(): string
    {
        if (! $this->opsi_makan) {
            return '-';
        }

        return self::OPSI_MAKAN_LABELS[$this->opsi_makan] ?? $this->opsi_makan;
    }

    public function getIsActiveLabelAttribute(): string
    {
        return $this->is_active ? 'Aktif' : 'Nonaktif';
    }
}
