<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class GalleryItem extends Model
{
    protected $table = 'ms_gallery_items';

    protected $fillable = [
        'judul',
        'deskripsi',
        'kategori',
        'foto',
        'is_active',
        'urutan',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'urutan' => 'integer',
    ];

    /** Kategori galeri — dipakai filter di halaman publik & form admin. */
    public const KATEGORI_LABELS = [
        'trip' => 'Open Trip',
        'custom' => 'Custom Trip',
        'rental' => 'Sewa Travel',
        'review' => 'Testimoni',
    ];

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? Storage::disk('public')->url($this->foto) : null;
    }

    public function getKategoriLabelAttribute(): string
    {
        return self::KATEGORI_LABELS[$this->kategori] ?? ucfirst((string) $this->kategori);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
