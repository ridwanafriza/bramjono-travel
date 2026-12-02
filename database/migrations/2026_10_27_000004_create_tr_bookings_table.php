<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel tr_bookings — hanya untuk environment testing (sqlite :memory:).
 * Guard hasTable: kalau sudah ada (MySQL produksi), migration dilewati.
 *
 * Catatan: struktur disamakan dengan model App\Models\Booking
 * (FK `user_id` + `schedule_id` + `package_id`), bukan dump lama di TUTORIAL.md yang
 * memakai `ms_users_id_users` / `tr_schedules_package_id`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tr_bookings')) {
            return;
        }

        Schema::create('tr_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('ms_users')->cascadeOnDelete();
            // schedule_id nullable: booking paket custom dipesan langsung
            // tanpa jadwal (lihat MySQL: schedule_id = YES)
            $table->foreignId('schedule_id')->nullable()->constrained('tr_schedules')->nullOnDelete();
            $table->foreignId('package_id')->nullable()->constrained('ms_travel_packages')->nullOnDelete();
            $table->string('nama_pemesan', 150);
            $table->string('no_hp_pemesan', 20);
            $table->string('email_pemesan', 150);
            $table->string('catatan', 500)->nullable();
            // catatan tambahan dari form pemesanan — di MySQL produksi ditambahkan
            // lewat database/sql/2026-11-29_add_catatan_tambahan.sql (bukan migrate)
            $table->string('catatan_tambahan', 500)->nullable();
            $table->integer('jumlah_peserta');
            $table->decimal('total_harga', 12, 2);
            $table->enum('status_pembayaran', ['belum_dp', 'dp', 'lunas'])->nullable();
            $table->string('bukti_transfer')->nullable();
            $table->decimal('nominal_bayar', 12, 2)->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->enum('status_booking', [
                'menunggu_verifikasi', 'disetujui', 'ditolak', 'dibatalkan', 'selesai',
            ])->nullable();
            $table->timestamp('whatsapp_sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('tr_bookings')) {
            Schema::dropIfExists('tr_bookings');
        }
    }
};
