@extends('layouts.admin')

@section('title', 'Dashboard - Panel Admin Bramjono')
@section('heading', 'Dashboard Admin')

@section('content')
    {{-- baris 1-3: chart, KPI, panel aksi — dipakai bersama dengan dashboard superadmin --}}
    @include('partials.dashboard-summary')

    {{-- ===== Baris 4: pemesanan terbaru + pintasan ===== --}}
    <div class="admin-grid" style="margin-top: 20px">
        <section class="form-card">
            <div class="section-head" style="margin-bottom: 15px">
                <div>
                    <h2 style="font-size: 22px">Pemesanan terbaru</h2>
                    <p class="muted">Enam pesanan yang masuk paling akhir.</p>
                </div>
                <a class="btn btn-outline" href="{{ route('admin.bookings.index') }}">
                    Lihat semua <i data-lucide="arrow-right"></i>
                </a>
            </div>

            @if ($pemesananTerbaru->isEmpty())
                <p class="empty">Belum ada pemesanan masuk.</p>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Pemesan</th>
                                <th>Paket / Jadwal</th>
                                <th>Status</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pemesananTerbaru as $booking)
                                <tr>
                                    <td><strong>{{ $booking->kode() }}</strong></td>
                                    <td>{{ $booking->nama_pemesan }}</td>
                                    <td>
                                        {{ $booking->schedule?->package?->nama_paket ?? $booking->package?->nama_paket ?? '-' }}
                                        <br><small class="muted">{{ $booking->created_at?->format('d M Y') ?? '-' }}</small>
                                    </td>
                                    <td>
                                        @if ($booking->status_booking === 'menunggu_verifikasi')
                                            <span class="status pending">Menunggu</span>
                                        @elseif ($booking->status_booking === 'disetujui')
                                            <span class="status success">Disetujui</span>
                                        @elseif ($booking->status_booking === 'ditolak')
                                            <span class="status danger">Ditolak</span>
                                        @else
                                            <span class="status">{{ ucfirst($booking->status_booking ?? '-') }}</span>
                                        @endif
                                    </td>
                                    <td>Rp{{ number_format($booking->total_harga, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="form-card">
            <h2 style="font-size: 22px">Pintasan modul</h2>
            <p class="muted">Akses cepat ke halaman kerja harian.</p>
            <div class="quick-grid">
                <a class="quick" href="{{ route('admin.packages.index') }}"><i data-lucide="map"></i> Paket Wisata</a>
                <a class="quick" href="{{ route('admin.schedules.index') }}"><i data-lucide="calendar-days"></i> Jadwal</a>
                <a class="quick" href="{{ route('admin.vehicles.index') }}"><i data-lucide="car-front"></i> Kendaraan</a>
                <a class="quick" href="{{ route('admin.bookings.index') }}"><i data-lucide="clipboard-list"></i> Pemesanan</a>
                <a class="quick" href="{{ route('admin.profile.show') }}"><i data-lucide="user-cog"></i> Profil Saya</a>
                <a class="quick" href="{{ route('home') }}"><i data-lucide="external-link"></i> Lihat Website</a>
            </div>
        </section>
    </div>
@endsection
