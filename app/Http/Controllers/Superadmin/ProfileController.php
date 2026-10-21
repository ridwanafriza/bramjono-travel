<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Concerns\UpdatesProfile;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman "Profil Saya" untuk superadmin — sama persis dengan profil
 * customer, cuma tampilannya pakai shell panel admin (layouts.admin).
 * Logic update dipakai bersama lewat trait UpdatesProfile.
 */
class ProfileController extends Controller
{
    use UpdatesProfile;

    /**
     * Tujuan redirect sukses = halaman profil superadmin.
     */
    protected function profileRouteName(): string
    {
        return 'superadmin.profile.show';
    }

    /**
     * Tampilkan halaman profil superadmin yang sedang login.
     */
    public function show(Request $request): View
    {
        return view('superadmin.profile', [
            'user' => $request->user(),
        ]);
    }
}
