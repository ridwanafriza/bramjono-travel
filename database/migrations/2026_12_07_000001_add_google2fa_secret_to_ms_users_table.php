<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ms_users: tambah kolom rahasia 2FA (dua faktor).
 *
 * Dipakai paket pragmarx/google2fa-laravel lewat config
 * `google2fa.otp_secret_column` — nilai kolom ini yang divalidasi terhadap
 * kode 6 digit dari aplikasi autentikator (Google Authenticator, dll).
 *
 * Tabel ms_users dibuat manual di phpMyAdmin, jadi migration ini harus
 * dijalanin juga di produksi: `php artisan migrate` (aman — ada guard
 * hasTable + hasColumn, jadi tidak error kalau kolomnya sudah ada).
 *
 * NULL = user belum mengaktifkan 2FA (dan karena itu tidak akan pernah
 * diminta kode oleh middleware RequireTwoFactor).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ms_users') || Schema::hasColumn('ms_users', 'google2fa_secret')) {
            return;
        }

        Schema::table('ms_users', function (Blueprint $table) {
            // secret base32 Google2FA umumnya 32 karakter; 64 biar ada margin
            $table->string('google2fa_secret', 64)->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('ms_users') && Schema::hasColumn('ms_users', 'google2fa_secret')) {
            Schema::table('ms_users', function (Blueprint $table) {
                $table->dropColumn('google2fa_secret');
            });
        }
    }
};
