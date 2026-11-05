<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

abstract class Controller
{
    /**
     * Validasi gagal saat submit dari modal: kembali ke halaman daftar dengan
     * ?modal=... supaya modal terbuka lagi dan pesan error tampil di dalamnya.
     * Submit dari halaman create/edit biasa dilempar seperti biasa.
     */
    protected function redirectModalBack(Request $request, ValidationException $e, string $indexRoute, array $extra = [])
    {
        $modal = $request->input('modal');

        if (! in_array($modal, ['create', 'edit'], true)) {
            throw $e;
        }

        return redirect()
            ->route($indexRoute, array_merge(['modal' => $modal], $extra))
            ->withInput($request->except(['password', 'password_confirmation']))
            ->withErrors($e->errors());
    }
}
