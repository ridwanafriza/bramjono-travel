{{--
    Pagination STANDAR untuk semua halaman index panel admin & superadmin
    (Paket, Jadwal, Pemesanan, Pengguna, Kendaraan).

    Letakkan tepat SETELAH penutup .table-wrap. Query string filter yang
    sedang aktif (q, status, dst.) otomatis ikut di tiap link halaman,
    jadi pindah halaman tidak menghapus hasil filter.

    Pakai:
        <x-pagination :paginator="$bookings" />

    Catatan: paginator datang dari ->paginate() di controller. Kalau satu
    halaman memuat lebih dari satu tabel (mis. Jadwal + Custom Trip), beri
    nama page berbeda di controller biar klik halaman tidak saling
    mengganggu tabel satunya.
--}}
@props([
    'paginator',
])

{{-- bawa semua query filter aktif ke link tiap halaman --}}
@php
    // bawa filter aktif (q, status, dst.) ke tiap link halaman
    $paginator = $paginator->withQueryString();
    // window ±2 halaman di sekitar halaman aktif, sisanya elipsis
    $from = max(1, $paginator->currentPage() - 2);
    $to = min($paginator->lastPage(), $paginator->currentPage() + 2);
@endphp

@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Navigasi halaman">
        <span class="muted">
            Menampilkan {{ number_format($paginator->firstItem()) }}–{{ number_format($paginator->lastItem()) }}
            dari {{ number_format($paginator->total()) }} data
        </span>

        <ul class="page-list">
            <li>
                @if ($paginator->onFirstPage())
                    <span class="page-btn is-disabled" aria-disabled="true">
                        <i data-lucide="chevron-left"></i>
                    </span>
                @else
                    <a class="page-btn" href="{{ $paginator->previousPageUrl() }}" aria-label="Halaman sebelumnya">
                        <i data-lucide="chevron-left"></i>
                    </a>
                @endif
            </li>

            {{-- halaman pertama + elipsis sebelum window --}}
            @if ($from > 1)
                <li><a class="page-btn" href="{{ $paginator->url(1) }}">1</a></li>
                @if ($from > 2)
                    <li><span class="page-dots">…</span></li>
                @endif
            @endif

            @for ($page = $from; $page <= $to; $page++)
                <li>
                    @if ($page === $paginator->currentPage())
                        <span class="page-btn is-active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="page-btn" href="{{ $paginator->url($page) }}">{{ $page }}</a>
                    @endif
                </li>
            @endfor

            {{-- elipsis + halaman terakhir setelah window --}}
            @if ($to < $paginator->lastPage())
                @if ($to < $paginator->lastPage() - 1)
                    <li><span class="page-dots">…</span></li>
                @endif
                <li><a class="page-btn" href="{{ $paginator->url($paginator->lastPage()) }}">{{ $paginator->lastPage() }}</a></li>
            @endif

            <li>
                @if ($paginator->onLastPage())
                    <span class="page-btn is-disabled" aria-disabled="true">
                        <i data-lucide="chevron-right"></i>
                    </span>
                @else
                    <a class="page-btn" href="{{ $paginator->nextPageUrl() }}" aria-label="Halaman berikutnya">
                        <i data-lucide="chevron-right"></i>
                    </a>
                @endif
            </li>
        </ul>
    </nav>
@endif
