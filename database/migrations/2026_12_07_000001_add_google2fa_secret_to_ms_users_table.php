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
 * Sesuai Aturan Emas tim, database produksi 100% manual (file SQL di
 * database/sql). Migration ini dipakai oleh test/CI (SQLite in-memory),
 * bukan untuk mengubah DB proyek.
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
            // Disimpan sebagai ciphertext (cast EncryptedOrPlaintext):
            // payload Laravel ~228 karakter, jadi pakai TEXT, bukan VARCHAR(64).
            $table->text('google2fa_secret')->nullable();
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
