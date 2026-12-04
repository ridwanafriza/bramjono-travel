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
        'harga_estimasi_max',
        'vehicle_id',
        'nama_hotel',
        'kategori_hotel',
        'is_active',
    ];

    protected $casts = [
        'harga_per_orang' => 'decimal:2',
        'harga_estimasi_max' => 'decimal:2',
        'is_active' => 'boolean',
        'tingkat_budget' => 'integer',
        'minimal_peserta' => 'integer',
        'vehicle_id' => 'integer',
        'kategori_hotel' => 'integer',
    ];

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'package_id');
    }

    /** Kendaraan yang dipakai paket ini. */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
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

    /**
     * Label harga tampilan. Custom Travel memakai rentang estimasi:
     * harga_per_orang = harga mulai, harga_estimasi_max = batas atas.
     * Paket lama yang harganya masih 0 diarahkan ke admin.
     */
    public function getHargaLabelAttribute(): string
    {
        $mulai = (float) $this->harga_per_orang;
        $maks = (float) $this->harga_estimasi_max;

        if ($this->kategori !== 'custom') {
            return 'Rp '.number_format($mulai, 0, ',', '.');
        }

        if ($mulai <= 0 && $maks <= 0) {
            return 'Hubungi admin';
        }

        if ($maks > $mulai) {
            return 'Mulai dari Rp '.number_format($mulai, 0, ',', '.')
                .' – Rp '.number_format($maks, 0, ',', '.').' /orang (estimasi)';
        }

        return 'Rp '.number_format($mulai, 0, ',', '.').' /orang (estimasi)';
    }
}
