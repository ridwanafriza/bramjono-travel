@extends('layouts.app')

@section('title', 'Profil Saya - Bramjono Transwisata')

@section('content')
    {{-- judul halaman, meniru .page-head di halaman statis --}}
    <div class="border-b border-gray-100 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-10">
            <span class="text-xs font-semibold uppercase tracking-widest text-brand-600">Akun</span>
            <h1 class="mt-1 text-3xl font-bold">Profil Saya</h1>
            <p class="mt-1.5 text-sm text-gray-500">Kelola data yang digunakan saat melakukan pemesanan.</p>
        </div>
    </div>

    <div class="mx-auto max-w-6xl px-4 py-10">
        {{-- pesan sukses dari session (->with('success', ...)) --}}
        @if (session('success'))
            <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-[280px_1fr]">
            {{-- kartu samping: avatar + ringkasan akun --}}
            <aside class="h-fit rounded-2xl border border-gray-100 bg-white p-6 text-center shadow-sm">
                <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-brand-500 text-2xl font-bold text-white">
                    {{ $user->initials() }}
                </div>
                <h2 class="mt-4 text-lg font-bold">{{ $user->name }}</h2>
                <p class="text-sm text-gray-500">{{ $user->email }}</p>
                <span class="mt-3 inline-block rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-ink">
                    {{ $user->roleLabel() }}
                </span>
                {{-- TODO: ubah foto profil (belum ada kolom avatar di ms_users) --}}
                <button type="button" disabled
                    class="btn-outline mt-5 w-full cursor-not-allowed opacity-60"
                    title="Fitur ubah foto belum tersedia">
                    Ubah Foto
                </button>
            </aside>

            <div class="space-y-6">
                {{-- form data diri --}}
                <form method="POST" action="{{ route('profile.update') }}"
                    class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
                    @csrf
                    @method('PUT')

                    <h2 class="text-lg font-bold">Informasi Akun</h2>
                    <p class="mt-1 text-sm text-gray-500">Nama, no. WhatsApp, dan email dipakai saat booking.</p>

                    <div class="mt-6 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="name" class="mb-1.5 block text-sm font-semibold">Nama</label>
                            <input id="name" name="name" type="text" required
                                value="{{ old('name', $user->name) }}"
                                class="input @error('name') input-error @enderror">
                            @error('name')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="phone" class="mb-1.5 block text-sm font-semibold">No. WhatsApp</label>
                            <input id="phone" name="phone" type="text" inputmode="numeric" required
                                value="{{ old('phone', $user->phone) }}" placeholder="082112345678"
                                class="input @error('phone') input-error @enderror">
                            @error('phone')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="sm:col-span-2">
                            <label for="email" class="mb-1.5 block text-sm font-semibold">Email</label>
                            <input id="email" name="email" type="email" required
                                value="{{ old('email', $user->email) }}" placeholder="nama@email.com"
                                class="input @error('email') input-error @enderror">
                            @error('email')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <button type="submit" class="btn-brand mt-6 sm:w-auto">Simpan Perubahan</button>
                </form>

                {{-- form ganti password --}}
                <form method="POST" action="{{ route('profile.password') }}"
                    class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
                    @csrf
                    @method('PUT')

                    <h2 class="text-lg font-bold">Ganti Password</h2>
                    <p class="mt-1 text-sm text-gray-500">Kosongkan semua kolom kalau tidak ingin mengganti password.</p>

                    <div class="mt-6 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="current_password" class="mb-1.5 block text-sm font-semibold">Password Lama</label>
                            <input id="current_password" name="current_password" type="password"
                                autocomplete="current-password"
                                class="input @error('current_password') input-error @enderror">
                            @error('current_password')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="mb-1.5 block text-sm font-semibold">Password Baru</label>
                            <input id="password" name="password" type="password" autocomplete="new-password"
                                class="input @error('password') input-error @enderror">
                            @error('password')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold">Ulangi Password Baru</label>
                            <input id="password_confirmation" name="password_confirmation" type="password"
                                autocomplete="new-password" class="input">
                        </div>
                    </div>

                    <button type="submit" class="btn-outline mt-6">Ganti Password</button>
                </form>
            </div>
        </div>
    </div>
@endsection
