<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel ms_vehicles — data kendaraan mandiri (dulu menumpang di
 * ms_travel_packages). Produksi buat lewat database/vehicles.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ms_vehicles')) {
            return;
        }

        Schema::create('ms_vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->enum('tipe', ['Hiace', 'Elf', 'Bus Besar', 'Minibus', 'Lainnya'])->default('Lainnya');
            $table->integer('kapasitas')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ms_vehicles');
    }
};
