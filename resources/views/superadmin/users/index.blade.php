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

    {{-- pencarian sederhana by nama / email --}}
    <form method="GET" action="{{ route('superadmin.users.index') }}" class="filters" style="grid-template-columns: 1fr auto">
        <div class="field">
            <label for="q">Cari pengguna</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Nama atau email...">
        </div>
        <div class="field" style="justify-content: flex-end">
            <button type="submit" class="btn btn-outline">Cari</button>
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
                            {{ $search !== '' ? 'Pengguna "'.$search.'" tidak ditemukan.' : 'Belum ada pengguna.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
