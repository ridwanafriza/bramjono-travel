<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

/**
 * Cast untuk rahasia yang wajib terenkripsi di database, tetapi tetap bisa
 * membaca data lama yang belum sempat dienkripsi (masa transisi).
 *
 * - set(): nilai baru selalu dienkripsi (kecuali sudah berbentuk ciphertext).
 * - get(): coba dekripsi; kalau gagal, anggap data lama plaintext dan
 *   kembalikan apa adanya. Jadi user yang sudah aktif 2FA sebelum patch ini
 *   tidak tiba-tiba terkunci / error DecryptException.
 *
 * Setelah nilai di-set ulang (mis. 2FA dimatikan lalu diaktifkan lagi),
 * nilainya otomatis tersimpan dalam bentuk terenkripsi.
 */
class EncryptedOrPlaintext implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null || $value === '') {
            return $value;
        }

        try {
            return Crypt::decryptString((string) $value);
        } catch (DecryptException) {
            // Data lama: masih plaintext. Jangan gagalkan request.
            return $value;
        }
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null || $value === '') {
            return [$key => null];
        }

        // Jangan enkripsi dua kali kalau nilai yang masuk sudah ciphertext
        // (mis. model di-fill dari toArray() miliknya sendiri).
        try {
            Crypt::decryptString((string) $value);

            return [$key => $value];
        } catch (DecryptException) {
            return [$key => Crypt::encryptString((string) $value)];
        }
    }
}
