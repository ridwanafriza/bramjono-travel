@extends('layouts.admin')

@section('title', 'Galeri - Bramjono Admin')
@section('heading', 'Galeri Website')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Galeri Website</h2>
            <p>Kelola foto dokumentasi yang tampil di halaman /galeri. Menerima JPG, JPEG, PNG, dan WebP.</p>
        </div>
        {{-- input lewat modal, tanpa pindah halaman --}}
        <button type="button" class="btn btn-primary" data-modal-open="modal-create">+ Tambah Foto</button>
    </div>

    <x-filter-toolbar
        :action="route('admin.gallery.index')"
        :search="$search"
        search-placeholder="Cari judul atau deskripsi..."
        search-label="Cari galeri"
        filter-title="Filter Galeri"
        :active-filter-count="$activeFilterCount"
        :reset-url="route('admin.gallery.index')">
        <div class="form-grid">
            <div class="field">
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori">
                    <option value="">Semua kategori</option>
                    @foreach ($kategoriOptions as $value => $label)
                        <option value="{{ $value }}" @selected($kategori === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
        </div>
    </x-filter-toolbar>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Judul</th>
                    <th>Kategori</th>
                    <th>Urutan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    @php
                        // data baris untuk form modal Edit, diisi JS dari data-form
                        $formData = [
                            'judul' => $item->judul,
                            'kategori' => $item->kategori,
                            'deskripsi' => $item->deskripsi,
                            'urutan' => $item->urutan,
                            'is_active' => (bool) $item->is_active,
                            'foto_url' => $item->foto_url,
                        ];
                    @endphp
                    <tr>
                        <td>
                            @if ($item->foto_url)
                                <img src="{{ $item->foto_url }}" alt="{{ $item->judul }}"
                                    loading="lazy" decoding="async"
                                    style="width: 84px; height: 56px; object-fit: cover; border-radius: 8px">
                            @else
                                <span class="muted">-</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $item->judul }}</strong>
                            @if ($item->deskripsi)
                                <div class="muted" style="font-size: 13px">
                                    {{ \Illuminate\Support\Str::limit($item->deskripsi, 80) }}
                                </div>
                            @endif
                        </td>
                        <td>{{ $item->kategori_label }}</td>
                        <td>{{ $item->urutan }}</td>
                        <td>
                            <span class="status {{ $item->is_active ? 'success' : 'pending' }}">
                                {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td>
                            <button type="button" class="btn btn-soft" data-modal-open="modal-edit"
                                data-action="{{ route('admin.gallery.update', $item) }}"
                                data-form="{{ json_encode($formData) }}">Edit</button>
                            <form method="POST" action="{{ route('admin.gallery.destroy', $item) }}" style="display: inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger"
                                    data-modal-open="modal-confirm"
                                    data-confirm="Yakin hapus foto {{ $item->judul }}?">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 34px 16px" class="muted">
                            @if ($search !== '')
                                Galeri "{{ $search }}" tidak ditemukan.
                            @elseif ($activeFilterCount > 0)
                                Tidak ada galeri yang cocok dengan filter.
                            @else
                                Belum ada foto galeri. Klik "Tambah Foto" untuk mengunggah.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$items" />

    {{-- ===== Modal Tambah ===== --}}
    <x-modal id="modal-create" title="Tambah Foto Galeri" :wide="true"
        :auto-open="request('modal') === 'create'">
        <form method="POST" data-loading-form action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data">
            @csrf
            {{-- penanda asal submit: kalau gagal validasi, redirect balik ke
                 ?modal=create supaya modal ini tampil lagi --}}
            <input type="hidden" name="modal" value="create">

            <p class="muted" style="margin-top: 0">
                Unggah dokumentasi perjalanan. Foto menerima JPG, JPEG, PNG, atau WebP.
            </p>

            <div class="form-grid">
                @include('admin.gallery._fields', [
                    'editing' => null,
                    'useOld' => request('modal') === 'create',
                    'requirePhoto' => true,
                ])
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </x-modal>

    {{-- ===== Modal Edit ===== --}}
    <x-modal id="modal-edit" title="Edit Foto Galeri" :wide="true"
        :auto-open="request('modal') === 'edit' && $editing !== null">
        {{-- action diisi JS saat tombol Edit diklik; setelah gagal validasi
             action diisi server dari $editing --}}
        <form method="POST" data-loading-form action="{{ $editing ? route('admin.gallery.update', $editing) : '' }}"
            enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <input type="hidden" name="modal" value="edit">

            <p class="muted" style="margin-top: 0">
                Perbarui foto {{ $editing?->judul ?? 'galeri' }}. Foto hanya diganti kalau file baru dipilih.
            </p>

            <div class="form-grid">
                @include('admin.gallery._fields', [
                    'editing' => $editing,
                    'useOld' => request('modal') === 'edit',
                    'requirePhoto' => false,
                ])
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </x-modal>
@endsection
