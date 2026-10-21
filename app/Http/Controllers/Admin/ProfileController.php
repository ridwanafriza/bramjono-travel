<?php

namespace App\Http\Controllers\Admin;

use App\Http\Concerns\UpdatesProfile;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman "Profil Saya" untuk administrator/staf.
 * Sama persis dengan profil superadmin, cuma tampilannya pakai shell
 * panel admin (layouts.admin) dan TIDAK punya akses kelola pengguna.
 * Logic update dipakai bersama lewat trait UpdatesProfile.
 */
class ProfileController extends Controller
{
    use UpdatesProfile;

    /**
     * Tujuan redirect sukses = halaman profil admin.
     */
    protected function profileRouteName(): string
    {
        return 'admin.profile.show';
    }

    /**
     * Tampilkan halaman profil admin yang sedang login.
     */
    public function show(Request $request): View
    {
        return view('admin.profile', [
            'user' => $request->user(),
        ]);
    }
}
