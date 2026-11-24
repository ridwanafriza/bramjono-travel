<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard superadmin: semua ringkasan modul (warisan dari
 * Admin\DashboardController) ditambah statistik & daftar pengguna.
 */
class DashboardController extends AdminDashboard
{
    public function show(Request $request): View
    {
        return view('superadmin.dashboard', array_merge($this->ringkasan($request), [
            'totalUsers' => User::count(),
            'totalCustomers' => User::where('role', 'customer')->count(),
            'totalAdmins' => User::whereIn('role', ['administrator', 'admin'])->count(),
            'totalSuperadmins' => User::where('role', 'superadmin')->count(),
            'latestUsers' => User::latest()->take(5)->get(),
        ]));
    }
}
