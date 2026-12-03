<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom foto destinasi wisata (JPG/PNG/WebP) untuk paket travel.
 * Menyimpan path relatif di disk "public", contoh: packages/abc123.jpg.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ms_travel_packages') || Schema::hasColumn('ms_travel_packages', 'foto_destinasi')) {
            return;
        }

        Schema::table('ms_travel_packages', function (Blueprint $table) {
            $table->string('foto_destinasi')->nullable()->after('deskripsi');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ms_travel_packages') || ! Schema::hasColumn('ms_travel_packages', 'foto_destinasi')) {
            return;
        }

        Schema::table('ms_travel_packages', function (Blueprint $table) {
            $table->dropColumn('foto_destinasi');
        });
    }
};
