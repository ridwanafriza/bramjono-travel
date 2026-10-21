<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\View\View;

/**
 * Dashboard superadmin versi Blade — pengganti public/superadmin.html
 * (yang isinya masih data dummy). Statistik diambil langsung dari DB.
 */
class DashboardController extends Controller
{
    public function show(): View
    {
        return view('superadmin.dashboard', [
            'totalUsers' => User::count(),
            'totalCustomers' => User::where('role', 'customer')->count(),
            'totalAdmins' => User::whereIn('role', ['administrator', 'admin'])->count(),
            'totalSuperadmins' => User::where('role', 'superadmin')->count(),
            'latestUsers' => User::latest()->take(5)->get(),
        ]);
    }
}
