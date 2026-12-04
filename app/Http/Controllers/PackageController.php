<?php

namespace App\Http\Controllers;

use App\Models\TravelPackage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function home(): View
    {
        $packages = TravelPackage::query()
            ->where('is_active', true)
            ->with('schedules')
            ->latest()
            ->take(6)
            ->get();

        return view('packages.home', compact('packages'));
    }

    public function index(Request $request): View
    {
        $query = TravelPackage::query()
            ->where('is_active', true)
            ->with('schedules');

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('nama_paket', 'like', "%{$search}%")
                    ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        $packages = $query->latest()->paginate(6);

        return view('packages.index', [
            'packages' => $packages,
            'kategori' => $request->kategori,
        ]);
    }

    public function openTrip(): View
    {
        $packages = TravelPackage::query()
            ->where('is_active', true)
            ->where('kategori', 'open_trip')
            ->with('schedules')
            ->latest()
            ->paginate(6);

        return view('packages.open-trip', compact('packages'));
    }

    public function paketTravel(): View
    {
        $packages = TravelPackage::query()
            ->where('is_active', true)
            ->where('kategori', 'paket_travel')
            ->with('schedules')
            ->latest()
            ->paginate(6);

        return view('packages.paket-travel', compact('packages'));
    }

    public function customTravel(Request $request): View
    {
        $packages = TravelPackage::query()
            ->where('is_active', true)
            ->where('kategori', 'custom')
            ->with('schedules')
            ->latest()
            ->get();

        // paket acuan permintaan (opsional): /custom-travel?package_id=5
        $referencedPackage = TravelPackage::query()
            ->whereKey($request->integer('package_id'))
            ->where('kategori', 'custom')
            ->first();

        return view('packages.custom-travel', [
            'packages' => $packages,
            'referencedPackage' => $referencedPackage,
        ]);
    }

    public function customTrip(): RedirectResponse
    {
        return redirect()->route('packages.custom-travel');
    }

    public function carter(): View
    {
        return view('packages.carter');
    }

    public function show(TravelPackage $travelPackage): View
    {
        // Hanya jadwal yang masih bisa dipesan: belum berangkat & tidak dibatalkan.
        $travelPackage->load(['schedules' => function ($query) {
            $query->where('status', '!=', 'dibatalkan')
                ->whereDate('tanggal_berangkat', '>=', today())
                ->orderBy('tanggal_berangkat');
        }]);

        return view('packages.show', [
            'package' => $travelPackage,
        ]);
    }
}
