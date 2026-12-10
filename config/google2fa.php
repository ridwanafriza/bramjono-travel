<?php

use PragmaRX\Google2FALaravel\Support\Constants;

return [

    /*
     * Enable / disable Google2FA.
     */
    'enabled' => env('OTP_ENABLED', true),

    /*
     * Lifetime in minutes.
     *
     * In case you need your users to be asked for a new one time passwords from time to time.
     *
     * 0 = cukup sekali per sesi login. Sesi sendiri sudah kedaluwarsa oleh
     * SESSION_LIFETIME (120 menit), jadi tidak perlu pengingat tambahan.
     */
    'lifetime' => env('OTP_LIFETIME', 0), // 0 = eternal

    /*
     * Renew lifetime at every new request.
     */
    'keep_alive' => env('OTP_KEEP_ALIVE', true),

    /*
     * Auth container binding.
     */
    'auth' => 'auth',

    /*
     * Guard.
     */
    'guard' => '',

    /*
     * 2FA verified session var.
     */
    'session_var' => 'google2fa',

    /*
     * One Time Password request input name.
     */
    'otp_input' => 'one_time_password',

    /*
     * One Time Password Window.
     *
     * Berapa "langkah" 30 detik ke belakang/depan yang masih diterima.
     * 1 = kode dari 30 detik sebelum & sesudahnya masih valid, jadi clock
     * drift di ponsel user tidak langsung bikin gagal terus.
     */
    'window' => 1,

    /*
     * Forbid user to reuse One Time Passwords.
     */
    'forbid_old_passwords' => false,

    /*
     * User's table column for google2fa secret.
     *
     * Kolom ms_users dari migration
     * 2026_12_07_000001_add_google2fa_secret_to_ms_users_table.
     */
    'otp_secret_column' => 'google2fa_secret',

    /*
     * One Time Password View.
     *
     * Halaman minta kode 6 digit yang dirender middleware RequireTwoFactor
     * saat user sudah login tapi belum membuktikan diri pakai autentikator.
     */
    'view' => 'auth.two-factor-challenge',

    /*
     * One Time Password error message.
     */
    'error_messages' => [
        'wrong_otp' => 'Kode tidak cocok. Ambil kode terbaru di aplikasi autentikator, lalu coba lagi.',
        'cannot_be_empty' => 'Kode 6 digit wajib diisi.',
        'unknown' => 'Verifikasi gagal. Coba lagi.',
    ],

    /*
     * Throw exceptions or just fire events?
     */
    'throw_exceptions' => env('OTP_THROW_EXCEPTION', true),

    /*
     * Which image backend to use for generating QR codes?
     *
     * Supports imagemagick, svg and eps
     */
    'qrcode_image_backend' => Constants::QRCODE_IMAGE_BACKEND_SVG,

];
