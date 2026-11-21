<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom vehicle_id di ms_travel_packages — relasi paket ke ms_vehicles.
 * Tanpa FK di sini (penghapusan kendaraan diblokir di kode selama masih
 * dipakai paket). Produksi pakai database/vehicles.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ms_travel_packages', 'vehicle_id')) {
            return;
        }

        Schema::table('ms_travel_packages', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('ms_travel_packages', 'vehicle_id')) {
            Schema::table('ms_travel_packages', function (Blueprint $table) {
                $table->dropIndex(['vehicle_id']);
                $table->dropColumn('vehicle_id');
            });
        }
    }
};
