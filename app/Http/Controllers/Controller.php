<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

abstract class Controller
{
    /**
     * Jumlah baris per halaman untuk semua daftar data panel admin,
     * superadmin, dan laporan — maksimal 10 supaya tidak ada yang harus
     * scroll panjang. Dipakai oleh ->paginate(self::PER_PAGE) di controller.
     */
    public const PER_PAGE = 10;

    /**
     * Validasi gagal saat submit dari modal: kembali ke halaman daftar dengan
     * ?modal=... supaya modal terbuka lagi dan pesan error tampil di dalamnya.
     * Submit dari halaman create/edit biasa dilempar seperti biasa.
     */
    protected function redirectModalBack(Request $request, ValidationException $e, string $indexRoute, array $extra = [])
    {
        $modal = $request->input('modal');

        if (! in_array($modal, ['create', 'edit', 'custom'], true)) {
            throw $e;
        }

        return redirect()
            ->route($indexRoute, array_merge(['modal' => $modal], $extra))
            ->withInput($request->except(['password', 'password_confirmation']))
            ->withErrors($e->errors());
    }

    /**
     * Ambil parameter filter tanggal dari query string.
     *
     * Mengembalikan string kosong kalau field-nya tidak diisi atau formatnya
     * bukan YYYY-MM-DD — jadi input sembarang dari URL tidak membuat query
     * error. Dipakai bersama oleh filter tanggal di halaman daftar
     * (Pemesanan, Jadwal, Pengguna).
     */
    protected function dateParam(Request $request, string $key): string
    {
        $value = (string) $request->query($key);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : '';
    }
}
