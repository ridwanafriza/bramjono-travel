@extends('layouts.admin')

@section('title', 'Edit Jadwal - Panel Admin Bramjono')
@section('heading', 'Edit Jadwal Trip')

@section('content')
    <div class="section-head">
        <div>
            <h2 style="font-size: 26px">Edit Jadwal</h2>
            <p>Perbarui jadwal {{ $schedule->package->nama_paket ?? '' }}
                ({{ $schedule->tanggal_berangkat?->format('d M Y') }}).</p>
        </div>
        <a class="btn btn-outline" href="{{ route('admin.schedules.index') }}">Kembali</a>
    </div>

    <div class="form-card" style="max-width: 900px">
        <form method="POST" action="{{ route('admin.schedules.update', $schedule) }}">
            @csrf
            @method('PUT')

            <div class="form-grid">
                <label class="full">
                    Paket <span style="color: #dc2626">*</span>
                    <select name="package_id" required>
                        <option value="">Pilih paket</option>
                        @foreach ($packages as $package)
                            <option value="{{ $package->id }}" @selected((int) old('package_id', $schedule->package_id) === $package->id)>
                                {{ $package->nama_paket }} ({{ $package->kategori_label }})
                            </option>
                        @endforeach
                    </select>
                    @error('package_id')
                    <div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Tanggal Berangkat <span style="color: #dc2626">*</span>
                    <input type="date" name="tanggal_berangkat"
                        value="{{ old('tanggal_berangkat', $schedule->tanggal_berangkat?->format('Y-m-d')) }}" required>
                    @error('tanggal_berangkat')
                    <div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Tanggal Pulang <span style="color: #dc2626">*</span>
                    <input type="date" name="tanggal_pulang"
                        value="{{ old('tanggal_pulang', $schedule->tanggal_pulang?->format('Y-m-d')) }}" required>
                    @error('tanggal_pulang')
                    <div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Kuota Kursi <span style="color: #dc2626">*</span>
                    <input type="number" name="kuota_kursi" value="{{ old('kuota_kursi', $schedule->kuota_kursi) }}" min="1"
                        required>
                    @error('kuota_kursi')
                    <div class="form-error">{{ $message }}</div>@enderror
                </label>

                <label>
                    Status Jadwal <span style="color: #dc2626">*</span>
                    <select name="status" required>
                        <option value="">Pilih status</option>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $schedule->status) === $value)>{{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')
                    <div class="form-error">{{ $message }}</div>@enderror
                </label>

                <div class="full muted">
                    Kursi terisi saat ini: <strong>{{ $schedule->kursi_terisi }}</strong> dari {{ $schedule->kuota_kursi }}
                    (sisa {{ $schedule->sisaKursi() }}). Kuota tidak boleh kurang dari yang sudah terisi.
                </div>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 18px">
                <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                <a class="btn btn-outline" href="{{ route('admin.schedules.index') }}">Batal</a>
            </div>
        </form>
    </div>
@endsection