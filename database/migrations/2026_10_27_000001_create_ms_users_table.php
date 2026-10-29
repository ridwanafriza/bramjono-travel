<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel ms_users — hanya untuk environment testing (sqlite :memory:).
 * Guard hasTable: kalau sudah ada (MySQL produksi), migration dilewati.
 * Struktur ikut TUTORIAL.md bagian 4 + kebutuhan model App\Models\User.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ms_users')) {
            return;
        }

        Schema::create('ms_users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('email', 150)->unique();
            $table->string('phone', 20)->unique();
            $table->string('password');
            $table->rememberToken();
            $table->enum('role', ['customer', 'administrator', 'superadmin'])->default('customer');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('ms_users')) {
            Schema::dropIfExists('ms_users');
        }
    }
};
