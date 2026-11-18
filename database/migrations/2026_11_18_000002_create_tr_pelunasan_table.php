<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel tr_pelunasan — bukti pelunasan sisa DP, dipisah dari tr_bookings
 * biar bukti DP asli tidak tertimpa. Produksi buat lewat database/reminder_dp.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tr_pelunasan')) {
            return;
        }

        Schema::create('tr_pelunasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('tr_bookings')->cascadeOnDelete();
            $table->decimal('nominal_bayar', 12, 2);
            $table->string('bukti_transfer');
            $table->enum('status', [
                'menunggu_verifikasi', 'disetujui', 'ditolak',
            ])->default('menunggu_verifikasi');
            $table->text('alasan_penolakan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('tr_pelunasan')) {
            Schema::dropIfExists('tr_pelunasan');
        }
    }
};
