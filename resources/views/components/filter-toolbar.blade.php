{{--
    Toolbar pencarian + filter STANDAR untuk semua halaman index
    panel admin & superadmin (Paket, Jadwal, Pemesanan, Pengguna, Kendaraan).

    Layout-nya selalu sama dan rata KANAN:

        [ kosong .................... ] [ tombol Filter + badge ] [ kotak search ]

    Bedanya cuma isi modal filter (lewat $slot) — mengikuti modul masing-masing.

    Pakai:
        <x-filter-toolbar
            :action="route('admin.packages.index')"
            :search="$search"
            search-placeholder="Nama paket..."
            search-label="Cari paket"
            filter-title="Filter Paket"
            :active-filter-count="$activeFilterCount"
            :reset-url="route('admin.packages.index')">
            <div class="form-grid"> ...field filter... </div>
        </x-filter-toolbar>

    Catatan penting: toolbar DAN modal berada di SATU <form method="GET">,
    jadi kolom pencarian + semua field filter ikut terkirim bersamaan.
    Tombol Reset/Terapkan juga dirender di sini biar sama persis di semua
    halaman — tidak usah ditulis ulang tiap view.
--}}
@props([
    'action',
    'search' => '',
    'searchPlaceholder' => 'Cari...',
    'searchLabel' => 'Cari',
    'filterTitle' => 'Filter',
    'activeFilterCount' => 0,
    'resetUrl' => null,
])

<form method="GET" action="{{ $action }}" class="filters filters-compact filters-end">
    {{-- tombol Filter: membuka modal berisi field filter modul ini --}}
    <div class="field field-filter">
        <button type="button" class="btn btn-outline" data-modal-open="modal-filter"
            aria-haspopup="dialog">
            <i data-lucide="sliders-horizontal"></i>
            <span class="btn-label">Filter</span>
            @if ($activeFilterCount > 0)
                <span class="filter-badge">{{ $activeFilterCount }}</span>
            @endif
        </button>
    </div>

    {{-- kotak pencarian: ikon search sekaligus tombol submit, satu kotak --}}
    <div class="field field-search">
        <div class="input-icon toolbar-search">
            <button type="submit" class="icon-submit" aria-label="Cari">
                <i data-lucide="search"></i>
            </button>
            <input id="q" name="q" type="search" value="{{ $search }}"
                placeholder="{{ $searchPlaceholder }}" enterkeyhint="search"
                aria-label="{{ $searchLabel }}">
        </div>
    </div>

    <x-modal id="modal-filter" title="{{ $filterTitle }}">
        {{ $slot }}

        <div class="modal-actions">
            @if ($resetUrl)
                <a class="btn btn-outline" href="{{ $resetUrl }}">Reset</a>
            @endif
            <button type="submit" class="btn btn-primary">
                <i data-lucide="sliders-horizontal"></i> Terapkan Filter
            </button>
        </div>
    </x-modal>
</form>
