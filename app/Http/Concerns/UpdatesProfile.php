<?php

namespace App\Http\Concerns;

use App\Support\PasswordPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Logic "Informasi Akun" + "Ganti Password" yang dipakai bersama oleh
 * ProfileController (customer), Superadmin\ProfileController, dan
 * Admin\ProfileController — aturan validasi cukup ditulis sekali.
 *
 * Controller pemakai cukup implement method profileRouteName() (route named
 * halaman profil masing-masing) buat tujuan redirect setelah sukses.
 */
trait UpdatesProfile
{
    /**
     * Route named halaman profil milik role ini (tujuan redirect sukses).
     * Diimplementasikan di controller pemakai, mis. 'superadmin.profile.show'.
     */
    abstract protected function profileRouteName(): string;

    /**
     * Simpan perubahan data diri (nama, email, no. WhatsApp).
     */
    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:ms_users,email,'.$user->id],
            'phone' => ['required', 'string', 'regex:/^[0-9]{9,15}$/', 'unique:ms_users,phone,'.$user->id],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai akun lain.',
            'phone.required' => 'No. WhatsApp wajib diisi.',
            'phone.regex' => 'No. WhatsApp hanya boleh angka (9-15 digit).',
            'phone.unique' => 'No. WhatsApp sudah dipakai akun lain.',
        ]);

        $user->update($data);

        return redirect()
            ->route($this->profileRouteName())
            ->with('success', 'Perubahan profil berhasil disimpan.');
    }

    /**
     * Ganti password (wajib isi password lama dulu).
     */
    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            // KEAMANAN: kebijakan password bersama (min 8 + huruf & angka,
            // cek kebocoran HIBP) — lihat App\Support\PasswordPolicy
            'password' => ['required', 'string', 'confirmed', PasswordPolicy::rule()],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ] + PasswordPolicy::messages());

        if (! Hash::check($data['current_password'], $user->password)) {
            return back()
                ->withErrors(['current_password' => 'Password lama salah.'])
                ->onlyInput('current_password');
        }

        // cast `password => hashed` di model User otomatis hash ulang
        $user->update(['password' => $data['password']]);

        // KEAMANAN: setelah ganti password, paksa hash baru + perbarui cookie
        // "ingat saya" perangkat INI. Sesi/cookie di perangkat lain mati pada
        // request berikutnya berkat middleware AuthenticateSession (bootstrap/app.php).
        // Tanpa baris ini, sesi curian tetap hidup sampai sesi kedaluwarsa (120 menit).
        Auth::logoutOtherDevices($data['password']);

        return redirect()
            ->route($this->profileRouteName())
            ->with('success', 'Password berhasil diganti.');
    }
}
