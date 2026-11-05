{{--
    Field form jadwal — dipakai 4 tempat: modal Tambah & Edit di halaman index,
    plus halaman create & edit terpisah.

    Parameter:
      $editing           = jadwal yang diedit (null saat tambah)
      $useOld            = tampilkan old() + pesan error (nyalakan hanya untuk
                           form yang tadi gagal validasi, biar tidak bocor ke form lain)
      $selectedPackageId = preselect paket (mis. dari link "Tambah Jadwal" di detail paket)
      $packages, $statusOptions = dari view pemanggil

    Field `kursi_terisi` tidak ada di sini karena dihitung otomatis dari pemesanan.
--}}
@php
    $editing = $editing ?? null;
    $useOld = $useOld ?? true;
    $selectedPackageId = $selectedPackageId ?? null;

    // old() dulu (kalau form ini tadi gagal validasi), lalu data jadwal
    $val = fn ($key, $default = null) => $useOld ? old($key, $default) : $default;
@endphp

<label class="full">
    Paket <span style="color: #dc2626">*</span>
    <select name="package_id" required>
        <option value="">Pilih paket</option>
        @foreach ($packages as $package)
            <option value="{{ $package->id }}"
                @selected((int) $val('package_id', $selectedPackageId ?? $editing?->package_id) === $package->id)>
                {{ $package->nama_paket }} ({{ $package->kategori_label }})
            </option>
        @endforeach
    </select>
    @if ($useOld)
        @error('package_id')
        <div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Tanggal Berangkat <span style="color: #dc2626">*</span>
    <input type="date" name="tanggal_berangkat"
        value="{{ $val('tanggal_berangkat', $editing?->tanggal_berangkat?->format('Y-m-d')) }}" required>
    @if ($useOld)
        @error('tanggal_berangkat')
        <div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Tanggal Pulang <span style="color: #dc2626">*</span>
    <input type="date" name="tanggal_pulang"
        value="{{ $val('tanggal_pulang', $editing?->tanggal_pulang?->format('Y-m-d')) }}" required>
    @if ($useOld)
        @error('tanggal_pulang')
        <div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Kuota Kursi <span style="color: #dc2626">*</span>
    <input type="number" name="kuota_kursi" value="{{ $val('kuota_kursi', $editing?->kuota_kursi) }}" min="1" required>
    @if ($useOld)
        @error('kuota_kursi')
        <div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>

<label>
    Status Jadwal <span style="color: #dc2626">*</span>
    <select name="status" required>
        <option value="">Pilih status</option>
        @foreach ($statusOptions as $value => $label)
            <option value="{{ $value }}" @selected($val('status', $editing?->status) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    @if ($useOld)
        @error('status')
        <div class="form-error">{{ $message }}</div>@enderror
    @endif
</label>
