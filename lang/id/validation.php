<?php

/*
|--------------------------------------------------------------------------
| Pesan Validasi (Bahasa Indonesia)
|--------------------------------------------------------------------------
|
| Hanya berisi aturan yang dipakai di project ini. Aturan lain otomatis
| fallback ke bahasa Inggris (APP_FALLBACK_LOCALE=en).
|
*/

return [

    'required' => 'Kolom :attribute wajib diisi.',
    'string' => 'Kolom :attribute harus berupa teks.',
    'email' => 'Kolom :attribute harus berupa alamat email yang valid.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'unique' => ':attribute sudah digunakan.',
    'regex' => 'Format :attribute tidak valid.',

    'min' => [
        'string' => 'Kolom :attribute minimal :min karakter.',
        'numeric' => 'Kolom :attribute minimal :min.',
    ],

    'max' => [
        'string' => 'Kolom :attribute maksimal :max karakter.',
        'numeric' => 'Kolom :attribute maksimal :max.',
    ],

    'attributes' => [
        'login' => 'Email / No. WhatsApp',
        'name' => 'Nama',
        'email' => 'Email',
        'phone' => 'No. WhatsApp',
        'password' => 'Password',
        'password_confirmation' => 'Konfirmasi password',
    ],

];
