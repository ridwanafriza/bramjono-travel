<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel peserta per pesanan (nama + nomor kursi).
 *
 * Hanya dipakai environment testing (sqlite :memory:). Untuk MySQL produksi,
 * jalankan database/sql/2026-12-02_add_booking_peserta.sql lewat phpMyAdmin —
 * BUKAN `php artisan migrate` (aturan tim: struktur DB lewat file SQL manual).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tr_booking_peserta')) {
            return;
        }

        Schema::create('tr_booking_peserta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('tr_bookings')->cascadeOnDelete();
            $table->string('nama', 150);
            $table->string('nomor_kursi', 10)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tr_booking_peserta');
    }
};
