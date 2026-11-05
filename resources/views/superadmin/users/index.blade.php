@extends('layouts.admin')

@section('title', 'Kelola Pengguna - Panel Superadmin Bramjono')
@section('heading', 'Pengguna')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Kelola Pengguna</h2>
            <p>Kelola akun customer, administrator, dan superadmin.</p>
        </div>
        {{-- input lewat modal --}}
        <button type="button" class="btn btn-primary" data-modal-open="modal-create">
            <i data-lucide="user-plus"></i> Tambah Pengguna
        </button>
    </div>

    {{-- Toolbar ringkas ala gambar: tombol Filter + kolom pencarian langsung
         tampil (tanpa toggle/popup) dipepetkan ke kiri dengan ukuran kecil —
         tidak stretch memenuhi lebar container. --}}
    <form method="GET" action="{{ route('superadmin.users.index') }}">
        <div class="filters filters-compact">
            <div class="field field-filter">
                <button type="button" class="btn btn-outline" data-modal-open="modal-filter"
                    aria-haspopup="dialog">
                    <i data-lucide="sliders-horizontal"></i> <span class="btn-label">Filter</span>
                    @if ($activeFilterCount > 0)
                        <span class="filter-badge">{{ $activeFilterCount }}</span>
                    @endif
                </button>
            </div>

            <div class="field field-search">
                <div class="input-icon toolbar-search">
                    {{-- ikon dulu (kiri) baru input — dua-duanya item flex di dalam
                         kotak yang sama, jadi isinya selalu selevel di tengah --}}
                    <button type="submit" class="icon-submit" aria-label="Cari">
                        <i data-lucide="search"></i>
                    </button>
                    <input id="q" name="q" type="search" value="{{ $search }}"
                        placeholder="Cari nama atau email..." enterkeyhint="search"
                        aria-label="Cari pengguna">
                </div>
            </div>
        </div>

        {{-- field filter satu form dengan kolom pencarian di atas,
             supaya pencarian + filter terkirim bersamaan --}}
        <x-modal id="modal-filter" title="Filter Pengguna">
            <div class="form-grid">
                <div class="field">
                    <label for="f-name">Nama</label>
                    <input id="f-name" name="name" type="text" value="{{ $filters['name'] }}"
                        placeholder="Nama lengkap...">
                </div>
                <div class="field">
                    <label for="f-email">Email</label>
                    <input id="f-email" name="email" type="text" value="{{ $filters['email'] }}"
                        placeholder="nama@email.com">
                </div>
                <div class="field">
                    <label for="f-phone">No. WhatsApp</label>
                    <input id="f-phone" name="phone" type="text" value="{{ $filters['phone'] }}"
                        placeholder="081234567890">
                </div>
                <div class="field">
                    <label for="f-role">Role</label>
                    <select id="f-role" name="role">
                        <option value="">Semua role</option>
                        @foreach ($roleOptions as $value => $label)
                            <option value="{{ $value }}" @selected($filters['role'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="f-from">Terdaftar dari</label>
                    <input id="f-from" name="registered_from" type="date"
                        value="{{ $filters['registered_from'] }}">
                </div>
                <div class="field">
                    <label for="f-to">Terdaftar sampai</label>
                    <input id="f-to" name="registered_to" type="date"
                        value="{{ $filters['registered_to'] }}">
                </div>
            </div>

            <div class="modal-actions">
                <a class="btn btn-outline" href="{{ route('superadmin.users.index') }}">Reset</a>
                <button type="submit" class="btn btn-primary">
                    <i data-lucide="sliders-horizontal"></i> Terapkan Filter
                </button>
            </div>
        </x-modal>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>WhatsApp</th>
                    <th>Role</th>
                    <th>Terdaftar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $item)
                    @php
                        // data baris untuk form modal Edit, diisi JS
                        // dari atribut data-form
                        $formData = [
                            'name' => $item->name,
                            'phone' => $item->phone,
                            'email' => $item->email,
                            'role' => $item->role,
                        ];
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $item->name }}</strong>
                            @if ($item->id === auth()->id())
                                <span class="badge orange">Kamu</span>
                            @endif
                        </td>
                        <td>{{ $item->email }}</td>
                        <td>{{ $item->phone }}</td>
                        <td>
                            <span class="status {{ $item->isSuperadmin() ? 'pending' : 'success' }}">
                                {{ $item->roleLabel() }}
                            </span>
                        </td>
                        <td>{{ $item->created_at?->format('d M Y') ?? '-' }}</td>
                        <td>
                            <button type="button" class="btn btn-soft" data-modal-open="modal-edit"
                                data-action="{{ route('superadmin.users.update', $item) }}"
                                data-form="{{ json_encode($formData) }}">Ubah</button>

                            {{-- hapus: form POST biasa, konfirmasi lewat modal global --}}
                            <form method="POST" action="{{ route('superadmin.users.destroy', $item) }}"
                                style="display: inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger"
                                    data-modal-open="modal-confirm"
                                    data-confirm="Yakin hapus pengguna {{ $item->name }}?">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 34px 16px" class="muted">
                            @if ($search !== '')
                                Pengguna "{{ $search }}" tidak ditemukan.
                            @elseif ($activeFilterCount > 0)
                                Tidak ada pengguna yang cocok dengan filter.
                            @else
                                Belum ada pengguna.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ===== Modal Tambah ===== --}}
    <x-modal id="modal-create" title="Tambah Pengguna" :wide="true"
        :auto-open="request('modal') === 'create'">
        <form method="POST" action="{{ route('superadmin.users.store') }}">
            @csrf
            {{-- penanda asal submit: kalau gagal validasi, redirect balik ke
                 ?modal=create supaya modal ini tampil lagi --}}
            <input type="hidden" name="modal" value="create">

            <p class="muted" style="margin-top: 0">Isi data akun. Password minimal 8 karakter.</p>

            <div class="form-grid">
                @include('superadmin.users._fields', [
                    'editing' => null,
                    'useOld' => request('modal') === 'create',
                ])
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Pengguna</button>
            </div>
        </form>
    </x-modal>

    {{-- ===== Modal Edit ===== --}}
    <x-modal id="modal-edit" title="Ubah Pengguna" :wide="true"
        :auto-open="request('modal') === 'edit' && $editing !== null">
        {{-- action diisi JS saat tombol Ubah diklik; setelah gagal validasi
             action diisi server dari $editing --}}
        <form method="POST" action="{{ $editing ? route('superadmin.users.update', $editing) : '' }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="modal" value="edit">

            <p class="muted" style="margin-top: 0">Kosongkan password kalau tidak ingin mengganti password akun ini.</p>

            <div class="form-grid">
                @include('superadmin.users._fields', [
                    'editing' => $editing,
                    'useOld' => request('modal') === 'edit',
                ])
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </x-modal>
@endsection
