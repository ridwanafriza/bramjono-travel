@extends('layouts.admin')

@section('title', 'Kelola Pengguna - Panel Superadmin Bramjono')
@section('heading', 'Pengguna')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Kelola Pengguna</h2>
            <p>Kelola akun customer, administrator, dan superadmin.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('superadmin.users.create') }}">
            <i data-lucide="user-plus"></i> Tambah Pengguna
        </a>
    </div>

    {{-- Toolbar ringkas ala gambar: tombol Filter + kolom pencarian langsung
         tampil (tanpa toggle/popup) dipepetkan ke kiri dengan ukuran kecil —
         tidak stretch memenuhi lebar container. --}}
    <form method="GET" action="{{ route('superadmin.users.index') }}">
        <div class="filters filters-compact">
            <div class="field field-filter">
                <button type="button" class="btn btn-outline" onclick="openFilterModal()"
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

        {{-- modal filter ("kulkas") — field-nya sengaja satu form dengan kolom
             pencarian di atas supaya pencarian + filter terkirim bersamaan --}}
        <div id="filterModal" class="modal" role="dialog" aria-modal="true"
            aria-labelledby="filterTitle">
            <div class="modal-card">
                <div class="modal-head">
                    <h3 id="filterTitle">Filter Pengguna</h3>
                    <button type="button" class="modal-close" onclick="closeFilterModal()"
                        aria-label="Tutup filter">
                        <i data-lucide="x"></i>
                    </button>
                </div>

                <div class="form-grid" style="margin-top: 18px">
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
            </div>
        </div>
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
                            <a class="btn btn-soft" href="{{ route('superadmin.users.edit', $item) }}">Ubah</a>

                            {{-- hapus: form POST biasa dengan @method('DELETE'),
                                 JS confirm di onclick sebagai pengganti modal --}}
                            <form method="POST" action="{{ route('superadmin.users.destroy', $item) }}"
                                style="display: inline"
                                onsubmit="return confirm('Yakin hapus pengguna {{ $item->name }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger">Hapus</button>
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

    <script>
        function openFilterModal() {
            var modal = document.getElementById('filterModal');
            if (!modal) return;
            modal.classList.add('show');
            var firstField = modal.querySelector('input, select');
            if (firstField) firstField.focus();
        }

        function closeFilterModal() {
            var modal = document.getElementById('filterModal');
            if (modal) modal.classList.remove('show');
        }

        document.addEventListener('DOMContentLoaded', function () {
            var modal = document.getElementById('filterModal');
            if (modal) {
                // klik area gelap di luar kartu = tutup modal
                modal.addEventListener('click', function (event) {
                    if (event.target === modal) closeFilterModal();
                });
            }

            // tombol Esc = tutup modal
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') closeFilterModal();
            });
        });
    </script>
@endsection
