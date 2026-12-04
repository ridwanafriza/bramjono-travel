<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class AboutProfile extends Model
{
    protected $table = 'ms_about_profiles';

    protected $fillable = [
        'hero_judul',
        'hero_deskripsi',
        'foto_hero',
        'tentang_judul',
        'tentang_deskripsi',
        'foto_story',
        'tahun_berdiri',
        'jenis_usaha',
        'area_layanan',
        'status_usaha',
        'legalitas_nib',
        'legalitas_izin',
        'legalitas_alamat',
        'nilai_judul',
        'nilai_deskripsi',
        'nilai_poin',
    ];

    /** URL publik foto hero (null kalau belum ada). */
    public function getFotoHeroUrlAttribute(): ?string
    {
        return $this->foto_hero ? Storage::disk('public')->url($this->foto_hero) : null;
    }

    /** URL publik foto story (null kalau belum ada). */
    public function getFotoStoryUrlAttribute(): ?string
    {
        return $this->foto_story ? Storage::disk('public')->url($this->foto_story) : null;
    }

    /**
     * Poin "Nilai kami" — satu baris di textarea menjadi satu <li>.
     */
    public function getNilaiPoinListAttribute(): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $this->nilai_poin))
            ->map(fn ($line) => trim((string) $line))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Profil About yang aktif (hanya satu baris — profil perusahaan).
     */
    public static function current(): ?self
    {
        return static::query()->oldest('id')->first();
    }
}
