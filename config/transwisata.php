<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Nomor WhatsApp Admin
    |--------------------------------------------------------------------------
    |
    | Format internasional tanpa tanda "+" (contoh: 6282112345678).
    | Dipakai tombol "Konfirmasi via WhatsApp" pada pesanan customer dan
    | tombol konsultasi di halaman detail paket.
    |
    */

    'whatsapp_admin' => env('WHATSAPP_ADMIN', '6282112345678'),

];
