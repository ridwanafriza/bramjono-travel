<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel ms_travel_packages — hanya untuk environment testing (sqlite :memory:).
 * Guard hasTable: kalau sudah ada (MySQL produksi), migration dilewati.
 * Struktur ikut TUTORIAL.md + kolom hasil rename teman (tipe_kendaraan, dll)
 * + enum kategori diperluas 'paket_travel' sesuai model TravelPackage.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ms_travel_packages')) {
            return;
        }

        Schema::create('ms_travel_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ms_users_id')->nullable()->constrained('ms_users');
            $table->string('nama_paket', 150);
            $table->enum('kategori', ['paket_travel', 'open_trip', 'custom']);
            $table->text('deskripsi')->nullable();
            $table->integer('tingkat_budget')->nullable();
            $table->enum('opsi_makan', ['include', 'exclude'])->nullable();
            $table->integer('minimal_peserta')->nullable();
            $table->decimal('harga_per_orang', 12, 2);
            $table->string('nama_kendaraan', 100)->nullable();
            $table->enum('tipe_kendaraan', ['Hiace', 'Elf', 'Bus Besar', 'Minibus', 'Lainnya'])->nullable();
            $table->integer('kapasitas_kendaraan')->nullable();
            $table->string('nama_hotel', 150)->nullable();
            $table->integer('kategori_hotel')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('ms_travel_packages')) {
            Schema::dropIfExists('ms_travel_packages');
        }
    }
};
