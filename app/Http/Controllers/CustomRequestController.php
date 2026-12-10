<?php

namespace App\Http\Controllers;

use App\Models\CustomRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomRequestController extends Controller
{
    /**
     * Simpan permintaan Custom Trip / Carter dari halaman /custom-travel.
     *
     * Wajib login (route dibungkus middleware auth) — user_id & handled_by
     * diambil dari session, bukan dari input browser.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'no_hp' => ['required', 'string', 'regex:/^[0-9]{9,15}$/'],
            'jenis_permintaan' => ['required', Rule::in(array_keys(CustomRequest::JENIS_LABELS))],
            'destinasi_rute' => ['required', 'string', 'max:255'],
            'tanggal_berangkat' => ['required', 'date'],
            'jumlah_peserta' => ['required', 'integer', 'min:1'],
            'durasi' => ['nullable', 'string', 'max:100'],
            'opsi_makan' => ['nullable', Rule::in(['include', 'exclude', 'discuss'])],
            'detail_kebutuhan' => ['nullable', 'string', 'max:2000'],
            'package_id' => ['nullable', 'integer', 'exists:ms_travel_packages,id'],
        ], [
            'nama.required' => 'Nama wajib diisi.',
            'nama.max' => 'Nama maksimal 150 karakter.',
            'no_hp.required' => 'No. WhatsApp wajib diisi.',
            'no_hp.regex' => 'No. WhatsApp harus berupa angka 9-15 digit.',
            'jenis_permintaan.required' => 'Jenis permintaan wajib dipilih.',
            'jenis_permintaan.in' => 'Jenis permintaan tidak valid.',
            'destinasi_rute.required' => 'Destinasi / rute wajib diisi.',
            'destinasi_rute.max' => 'Destinasi / rute maksimal 255 karakter.',
            'tanggal_berangkat.required' => 'Tanggal berangkat wajib diisi.',
            'tanggal_berangkat.date' => 'Tanggal berangkat tidak valid.',
            'jumlah_peserta.required' => 'Jumlah peserta wajib diisi.',
            'jumlah_peserta.integer' => 'Jumlah peserta harus berupa angka.',
            'jumlah_peserta.min' => 'Jumlah peserta minimal 1.',
            'durasi.max' => 'Durasi maksimal 100 karakter.',
            'opsi_makan.in' => 'Opsi makan tidak valid.',
            'detail_kebutuhan.max' => 'Detail kebutuhan maksimal 2000 karakter.',
            'package_id.exists' => 'Paket acuan tidak valid.',
        ]);

        // user_id & status di-set eksplisit (bukan mass assignment): customer
        // tidak boleh menentukan status atau siapa admin yang menanganinya.
        $customRequest = new CustomRequest;
        $customRequest->fill($data);
        $customRequest->user_id = $request->user()->id;
        $customRequest->status = 'menunggu';
        $customRequest->save();

        return redirect()
            ->route('packages.custom-travel')
            ->with('success', 'Permintaan custom trip berhasil dikirim. Tim kami akan menghubungi kamu via WhatsApp.');
    }
}
