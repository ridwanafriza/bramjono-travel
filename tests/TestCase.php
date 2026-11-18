<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    /**
     * Tabel `tr_custom_requests` dibuat MANUAL di MySQL lewat phpMyAdmin
     * (database/custom_requests.sql) dan sengaja TIDAK punya file migration —
     * Aturan Emas tim: struktur DB = diskusi tim, tanpa `artisan migrate`.
     *
     * Environment test (sqlite :memory:) tetap butuh tabel ini supaya
     * `php artisan test` lolos, jadi dibuat di sini — bukan di database/migrations.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (Schema::hasTable('ms_users') && ! Schema::hasTable('tr_custom_requests')) {
            Schema::create('tr_custom_requests', function ($table) {
                $table->id();
                $table->foreignId('user_id')->constrained('ms_users')->cascadeOnDelete();
                $table->foreignId('package_id')->nullable()->constrained('ms_travel_packages')->nullOnDelete();
                $table->foreignId('handled_by')->nullable()->constrained('ms_users')->nullOnDelete();
                $table->string('nama', 150);
                $table->string('no_hp', 20);
                $table->enum('jenis_permintaan', ['custom_trip', 'carter', 'lainnya']);
                $table->string('destinasi_rute', 255);
                $table->date('tanggal_berangkat');
                $table->integer('jumlah_peserta');
                $table->string('durasi', 100)->nullable();
                $table->enum('opsi_makan', ['include', 'exclude', 'discuss'])->nullable();
                $table->text('detail_kebutuhan')->nullable();
                $table->enum('status', [
                    'menunggu', 'diproses', 'disetujui', 'ditolak', 'selesai',
                ])->default('menunggu');
                // alasan penolakan — diisi admin saat status = ditolak
                $table->text('alasan_penolakan')->nullable();
                $table->timestamps();
            });
        }
    }
}
