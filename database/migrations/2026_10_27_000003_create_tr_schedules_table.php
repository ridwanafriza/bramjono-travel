<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel tr_schedules — hanya untuk environment testing (sqlite :memory:).
 * Guard hasTable: kalau sudah ada (MySQL produksi), migration dilewati.
 *
 * Catatan: struktur disamakan dengan model App\Models\Schedule
 * (PK `id` + FK `package_id`), bukan dump lama di TUTORIAL.md yang
 * memakai `package_id` sebagai PK — model Eloquent butuh `id`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tr_schedules')) {
            return;
        }

        Schema::create('tr_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained('ms_travel_packages')->cascadeOnDelete();
            $table->date('tanggal_berangkat');
            $table->date('tanggal_pulang');
            $table->integer('kuota_kursi');
            $table->integer('kursi_terisi')->default(0);
            $table->enum('status', ['tersedia', 'hampir_penuh', 'penuh', 'dibatalkan'])->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('tr_schedules')) {
            Schema::dropIfExists('tr_schedules');
        }
    }
};
