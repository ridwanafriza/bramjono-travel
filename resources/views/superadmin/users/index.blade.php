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

    {{-- Toolbar standar (rata kanan): tombol Filter -> modal + kolom pencarian
         berikon. Isi modal = field filter khusus pengguna. --}}
    <x-filter-toolbar
        :action="route('superadmin.users.index')"
        :search="$search"
        search-placeholder="Cari nama atau email..."
        search-label="Cari pengguna"
        filter-title="Filter Pengguna"
        :active-filter-count="$activeFilterCount"
        :reset-url="route('superadmin.users.index')">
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
    </x-filter-toolbar>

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
                            {{-- Lihat membuka modal detail milik baris ini (render server-side) --}}
                            <button type="button" class="btn btn-outline"
                                data-modal-open="user-detail-{{ $item->id }}">Lihat</button>
                            @if ($item->isManageable())
                                @php
                                    // data baris untuk form modal Edit, diisi JS
                                    // dari atribut data-form
                                    $formData = [
                                        'name' => $item->name,
                                        'phone' => $item->phone,
                                        'email' => $item->email,
                                    ];
                                @endphp
                                <button type="button" class="btn btn-soft" data-modal-open="modal-edit"
                                    data-action="{{ route('superadmin.users.update', $item) }}"
                                    data-form="{{ json_encode($formData) }}">Ubah</button>
                            @endif

                            @if ($item->id !== auth()->id())
                                {{-- hapus: form POST biasa, konfirmasi lewat modal global --}}
                                <form method="POST" action="{{ route('superadmin.users.destroy', $item) }}"
                                    style="display: inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger"
                                        data-modal-open="modal-confirm"
                                        data-confirm="Yakin hapus pengguna {{ $item->name }}?">Hapus</button>
                                </form>
                            @endif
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

    <x-pagination :paginator="$users" />

    {{--
        Satu modal detail per pengguna, dirender langsung dari data halaman
        (pola sama dengan modal Detail Pemesanan) — tidak ada JS pengisi data.
    --}}
    @foreach ($users as $item)
        <x-modal id="user-detail-{{ $item->id }}" title="Detail Pengguna {{ $item->name }}">
            <div class="form-grid">
                <div class="full">
                    <strong>Nama Lengkap</strong>
                    <div style="margin-top: 6px">
                        {{ $item->name }}
                        @if ($item->id === auth()->id())
                            <span class="badge orange">Kamu</span>
                        @endif
                    </div>
                </div>
                <div>
                    <strong>Email</strong>
                    <div style="margin-top: 6px">{{ $item->email }}</div>
                </div>
                <div>
                    <strong>No. WhatsApp</strong>
                    <div style="margin-top: 6px">{{ $item->phone ?: '-' }}</div>
                </div>
                <div>
                    <strong>Role</strong>
                    <div style="margin-top: 6px">
                        <span class="status {{ $item->isSuperadmin() ? 'pending' : 'success' }}">{{ $item->roleLabel() }}</span>
                    </div>
                </div>
                <div>
                    <strong>Terdaftar</strong>
                    <div style="margin-top: 6px">{{ $item->created_at?->format('d M Y H:i') ?? '-' }}</div>
                </div>
                <div class="full">
                    <strong>Terakhir Diubah</strong>
                    <div style="margin-top: 6px">{{ $item->updated_at?->format('d M Y H:i') ?? '-' }}</div>
                </div>
            </div>

            @if ($item->id === auth()->id())
                <p class="muted" style="margin-bottom: 0">
                    Ini akun kamu sendiri — penghapusan akun sendiri tidak diizinkan.
                </p>
            @endif

            <div class="modal-actions">
                <button type="button" class="btn btn-primary" data-modal-close>Tutup</button>
            </div>
        </x-modal>
    @endforeach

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
    <x-modal id="modal-edit" title="Ubah Pengguna" :wide="true" :auto-open="$editing !== null">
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
                    'isEdit' => true,
                    'useOld' => $editing !== null,
                ])
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </x-modal>
@endsection
