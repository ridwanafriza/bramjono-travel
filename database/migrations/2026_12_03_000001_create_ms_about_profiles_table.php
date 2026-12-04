<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ms_about_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('hero_judul');
            $table->text('hero_deskripsi')->nullable();
            $table->string('foto_hero')->nullable();
            $table->string('tentang_judul')->nullable();
            $table->text('tentang_deskripsi')->nullable();
            $table->string('foto_story')->nullable();
            $table->string('tahun_berdiri', 20)->nullable();
            $table->string('jenis_usaha', 100)->nullable();
            $table->string('area_layanan', 100)->nullable();
            $table->string('status_usaha', 50)->nullable();
            $table->text('legalitas_nib')->nullable();
            $table->text('legalitas_izin')->nullable();
            $table->text('legalitas_alamat')->nullable();
            $table->string('nilai_judul')->nullable();
            $table->text('nilai_deskripsi')->nullable();
            $table->text('nilai_poin')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ms_about_profiles');
    }
};
