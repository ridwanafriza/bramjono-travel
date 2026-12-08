{{--
    Field form pengguna — dipakai 4 tempat: modal Tambah & Edit di halaman
    Pengguna (superadmin), plus halaman create & edit terpisah.

    Parameter:
      $editing = user yang diedit (null saat tambah atau sebelum modal diisi JS)
      $isEdit  = form ubah, meski modal belum diisi
      $useOld  = tampilkan old() + pesan error (nyalakan hanya untuk form
                 yang tadi gagal validasi)

    Password tidak pernah ditampilkan ulang dari old() — selalu kosong
    setelah gagal validasi.
--}}
@php
    $editing = $editing ?? null;
    $isEdit = $isEdit ?? ($editing !== null);
    $useOld = $useOld ?? true;

    // old() dulu (kalau form ini tadi gagal validasi), lalu data user
    $val = fn ($key, $default = null) => $useOld ? old($key, $default) : $default;
@endphp

<label>
    Nama
    <input name="name" type="text" required value="{{ $val('name', $editing?->name) }}">
    @if ($useOld)
        @error('name')
            <span class="field-error">{{ $message }}</span>
        @enderror
    @endif
</label>

<label>
    No. WhatsApp
    <input name="phone" type="text" inputmode="numeric" required placeholder="081200000000"
        value="{{ $val('phone', $editing?->phone) }}">
    @if ($useOld)
        @error('phone')
            <span class="field-error">{{ $message }}</span>
        @enderror
    @endif
</label>

<label>
    Email
    <input name="email" type="email" required placeholder="nama@email.com"
        value="{{ $val('email', $editing?->email) }}">
    @if ($useOld)
        @error('email')
            <span class="field-error">{{ $message }}</span>
        @enderror
    @endif
</label>

@if (! $isEdit)
    <label>
        Role
        <select name="role" required>
            {{-- opsi role dari User::ROLE_LABELS --}}
            @foreach (\App\Models\User::roleOptions() as $value => $label)
                <option value="{{ $value }}" @selected($val('role') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @if ($useOld)
            @error('role')
                <span class="field-error">{{ $message }}</span>
            @enderror
        @endif
    </label>
@endif

<label>
    {{ $isEdit ? 'Password Baru (opsional)' : 'Password' }}
    <span class="field-wrap">
        {{-- tanpa old(): password tidak ditampilkan ulang --}}
        <input name="password" type="password" autocomplete="new-password"
            placeholder="{{ $isEdit ? 'Biarkan kosong kalau tidak diganti' : 'Min. 8 karakter, huruf & angka' }}"
            @if ($isEdit) @else required @endif>
        <button type="button" class="pw-toggle" data-pw-toggle
            aria-label="Tampilkan password" title="Tampilkan password">
            <i data-lucide="eye"></i>
        </button>
    </span>
    <small class="field-hint">Minimal 8 karakter, memuat huruf dan angka.</small>
    @if ($useOld)
        @error('password')
            <span class="field-error">{{ $message }}</span>
        @enderror
    @endif
</label>

<label>
    {{ $isEdit ? 'Ulangi Password Baru' : 'Ulangi Password' }}
    <span class="field-wrap">
        <input name="password_confirmation" type="password" autocomplete="new-password"
            @if (! $isEdit) required @endif>
        <button type="button" class="pw-toggle" data-pw-toggle
            aria-label="Tampilkan password" title="Tampilkan password">
            <i data-lucide="eye"></i>
        </button>
    </span>
</label>
