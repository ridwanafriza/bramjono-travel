<?php

namespace App\Http\Controllers;

use App\Http\Concerns\UpdatesProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Edit profil "Profil Saya" (customer, admin, superadmin).
 *
 * Halaman ini pengganti public/profile.html yang dulu dikirim lewat fetch JSON.
 * Sekarang form POST biasa + @csrf + validasi server-side + redirect + flash.
 * Logic update dipakai bersama lewat trait UpdatesProfile.
 */
class ProfileController extends Controller
{
    use UpdatesProfile;

    /**
     * Tujuan redirect sukses = halaman profil customer.
     */
    protected function profileRouteName(): string
    {
        return 'profile';
    }

    /**
     * Tampilkan halaman profil user yang sedang login.
     */
    public function show(Request $request): View
    {
        return view('profile', [
            'user' => $request->user(),
        ]);
    }
}
