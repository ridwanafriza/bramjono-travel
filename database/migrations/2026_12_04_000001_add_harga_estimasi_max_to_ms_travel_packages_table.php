<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Batas atas estimasi harga untuk paket Custom Travel (custom trip/carter).
 * harga_per_orang dipakai sebagai harga mulai dari; kolom ini nullable
 * supaya paket lama dan paket non-custom tidak berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ms_travel_packages') || Schema::hasColumn('ms_travel_packages', 'harga_estimasi_max')) {
            return;
        }

        Schema::table('ms_travel_packages', function (Blueprint $table) {
            $table->decimal('harga_estimasi_max', 12, 2)->nullable()->after('harga_per_orang');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('ms_travel_packages') || ! Schema::hasColumn('ms_travel_packages', 'harga_estimasi_max')) {
            return;
        }

        Schema::table('ms_travel_packages', function (Blueprint $table) {
            $table->dropColumn('harga_estimasi_max');
        });
    }
};
