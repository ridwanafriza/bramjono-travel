<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Permintaan Custom Trip / Carter dari customer (tabel tr_custom_requests).
 *
 * Diisi dari halaman publik /custom-travel (wajib login) dan ditampilkan
 * di panel admin/superadmin pada halaman Jadwal.
 *
 * Relasi (lihat database/custom_requests.sql):
 *   user_id     -> ms_users.id          (wajib, CASCADE)
 *   package_id  -> ms_travel_packages.id (opsional, SET NULL)
 *   handled_by  -> ms_users.id          (opsional, SET NULL)
 */
class CustomRequest extends Model
{
    protected $table = 'tr_custom_requests';

    /**
     * status, alasan_penolakan, dan handled_by sengaja TIDAK fillable:
     * customer hanya boleh mengisi data permintaan, sedangkan status dan
     * siapa admin yang menangani hanya boleh di-set eksplisit oleh controller
     * admin (lihat ScheduleController::updateCustomStatus).
     */
    protected $fillable = [
        'user_id',
        'package_id',
        'nama',
        'no_hp',
        'jenis_permintaan',
        'destinasi_rute',
        'tanggal_berangkat',
        'jumlah_peserta',
        'durasi',
        'opsi_makan',
        'detail_kebutuhan',
    ];

    protected $casts = [
        'tanggal_berangkat' => 'date',
        'jumlah_peserta' => 'integer',
    ];

    /** Status verifikasi permintaan oleh admin. */
    public const STATUS_LABELS = [
        'menunggu' => 'Menunggu',
        'diproses' => 'Diproses',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'selesai' => 'Selesai',
    ];

    /** Jenis permintaan sesuai pilihan di form. */
    public const JENIS_LABELS = [
        'custom_trip' => 'Custom Trip',
        'carter' => 'Carter (Sewa Kendaraan)',
        'lainnya' => 'Lainnya',
    ];

    /** Opsi makan sesuai pilihan di form (null = tidak ditentukan). */
    public const OPSI_MAKAN_LABELS = [
        '' => 'Tidak ditentukan',
        'include' => 'Include Makan',
        'exclude' => 'Exclude Makan',
        'discuss' => 'Bisa dibicarakan',
    ];

    /** Pengirim permintaan (relasi 1 user : N permintaan). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Paket custom yang jadi acuan permintaan (opsional). */
    public function package(): BelongsTo
    {
        return $this->belongsTo(TravelPackage::class, 'package_id');
    }

    /** Admin/superadmin yang menangani (mengubah status) permintaan. */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * Tipe untuk filter riwayat pesanan customer: semua permintaan
     * Custom Trip / Carter selalu masuk kategori "custom_trip".
     *
     * Nilainya sama dengan milik Booking (lihat Booking::getTipeAttribute).
     */
    public function getTipeAttribute(): string
    {
        return 'custom_trip';
    }

    public function getStatusLabelAttribute(): string
    {
        if (! $this->status) {
            return '-';
        }

        return self::STATUS_LABELS[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function getJenisPermintaanLabelAttribute(): string
    {
        return self::JENIS_LABELS[$this->jenis_permintaan] ?? '-';
    }

    public function getOpsiMakanLabelAttribute(): string
    {
        return self::OPSI_MAKAN_LABELS[$this->opsi_makan ?? ''] ?? 'Tidak ditentukan';
    }

    /**
     * Badge CSS untuk status (pola .status.success / .pending / .danger).
     */
    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'disetujui', 'selesai' => 'success',
            'ditolak' => 'danger',
            default => 'pending',
        };
    }
}
