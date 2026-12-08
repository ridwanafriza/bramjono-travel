<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/**
 * Kebijakan password bersama untuk semua jalur membuat/mengganti password:
 * register, ganti password profil (customer/admin/superadmin), dan
 * pembuatan/penggantian pengguna oleh superadmin.
 *
 * Hasil audit keamanan Des 2026: sebelumnya validasi cuma "min:8" —
 * "12345678" dan "abcdefgh" lolos semua. Kebijakan sekarang:
 *
 *  - minimal 8 karakter
 *  - wajib memuat huruf DAN angka ("12345678" / "abcdefgh" langsung tolak)
 *  - tidak boleh termasuk password yang pernah bocor di kebocoran data
 *    publik (Have I Been Pwned). Ceknya k-anonymity: server hanya mengirim
 *    5 karakter pertama hash SHA-1 — password asli tidak pernah keluar.
 *
 * Kenapa tidak pakai paket zxcvbn pihak ketiga: aturan bawaan Laravel ini
 * sudah menutup kasus terlemah (password umum/terbocor) tanpa menambah
 * dependensi baru — dan dependensi baru = permukaan serangan baru yang
 * harus dipelihera (lihat riwayat sisa filament/livewire di proyek ini).
 */
final class PasswordPolicy
{
    /**
     * Instance aturan password untuk divalidasi ke field "password".
     */
    public static function rule(): Password
    {
        $rule = Password::min(8)
            ->letters()
            ->numbers();

        // Cek Have I Been Pwned dilewati di lingkungan test supaya test tidak
        // bergantung jaringan eksternal. Di produksi: aktif — dan kalau HIBP
        // tidak terjangkau, verifikasi GAGAL-TERBUKA (password tetap diterima,
        // lihat NotPwnedVerifier) sehingga register tidak pernah error
        // gara-gara API eksternal sedang mati.
        if (! app()->environment('testing')) {
            $rule->uncompromised();
        }

        return $rule;
    }

    /**
     * Pesan error Indonesia untuk kegagalan sub-aturan di atas.
     * Dipakai sebagai array $messages kedua pada $request->validate(...).
     */
    public static function messages(string $attribute = 'password'): array
    {
        return [
            $attribute.'.string' => 'Password harus berupa teks.',
            $attribute.'.min' => 'Password minimal 8 karakter.',
            $attribute.'.letters' => 'Password harus memuat minimal satu huruf.',
            $attribute.'.numbers' => 'Password harus memuat minimal satu angka.',
            $attribute.'.uncompromised' => 'Password ini termasuk password yang pernah bocor di kebocoran data publik. Pilih password lain.',
        ];
    }
}
