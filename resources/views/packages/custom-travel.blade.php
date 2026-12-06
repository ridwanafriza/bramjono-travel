@extends('layouts.app')

@section('title', 'Custom Travel - Bramjono Transwisata')

@section('content')
    <main>
      <section class="page-head">
        <div class="container">
          <span class="eyebrow">Layanan</span>
          <h1>Custom Travel</h1>
          <p>
            Custom Travel mencakup Custom Trip dan Carter yang dapat disesuaikan dengan kebutuhan customer. Jadwal dan harga dapat disesuaikan berdasarkan permintaan.
          </p>
        </div>
      </section>
      <section class="section">
        <div class="container">
          <div class="service-grid two" style="margin-bottom: 30px">
            <a class="service-card" href="{{ route('packages.carter') }}">
              <div>
                <div class="icon"><i data-lucide="car-front"></i></div>
                <span class="service-number">01</span>
                <h3>Carter</h3>
                <p>Sewa kendaraan dengan supir untuk kebutuhan perjalanan sesuai keinginan.</p>
                <span class="text-link">Lihat Detail <i data-lucide="arrow-right"></i></span>
              </div>
            </a>
            <a class="service-card" href="#form-custom">
              <div>
                <div class="icon"><i data-lucide="route"></i></div>
                <span class="service-number">02</span>
                <h3>Custom Trip</h3>
                <p>Rencanakan itinerary, kendaraan, hotel, dan makan sesuai kebutuhanmu.</p>
                <span class="text-link">Ajukan Permintaan <i data-lucide="arrow-right"></i></span>
              </div>
            </a>
          </div>

          <div class="section-head">
            <div>
              <h2>Paket Custom Tersedia</h2>
              <p>Beberapa paket custom yang bisa jadi referensi</p>
            </div>
          </div>
          <div class="cards package-grid">
            @forelse ($packages as $package)
              <a class="card" href="{{ route('packages.show', $package) }}">
                <div class="card-img">
                  <img
                    src="{{ $package->foto_destinasi_url ?: 'https://images.unsplash.com/photo-1465146344425-f00d5f5c8f07?auto=format&fit=crop&w=1800&q=80' }}"
                    alt="{{ $package->nama_paket }}"
                    loading="lazy" decoding="async" data-shimmer
                  />
                </div>
                <div class="card-body">
                  <span class="badge orange">Custom Travel</span>
                  <h3>{{ $package->nama_paket }}</h3>
                  <p>Custom Travel (Custom Trip & Carter) · Dapat disesuaikan dengan kebutuhan • {{ $package->opsi_makan_label }}</p>
                  <strong>{{ $package->harga_label }}</strong>
                  <span class="btn btn-outline full-btn">Lihat Detail <i data-lucide="arrow-right"></i></span>
                </div>
              </a>
            @empty
              <p class="muted">Belum ada paket custom tersedia. Silakan ajukan permintaan custom trip/carter di bawah.</p>
            @endforelse
          </div>
        </div>
      </section>

      <section class="section" id="form-custom">
        <div class="container form-layout">
          <form
            class="form-card"
            id="form-custom-request"
            method="POST"
            action="{{ route('custom.store') }}"
          >
            @csrf
            @if ($referencedPackage ?? null)
              <input type="hidden" name="package_id" value="{{ $referencedPackage->id }}">
            @endif
            <h2>Ajukan Custom Trip / Carter</h2>
            <p class="muted">
              Isi kebutuhan perjalananmu. Bisa request kendaraan (Carter) atau full Custom Trip (kendaraan, hotel, itinerary, makan).
            </p>
            @if ($referencedPackage ?? null)
              <div
                style="margin-bottom: 16px; padding: 10px 12px; background: var(--brand-soft, #f7f8f9); border: 1px solid var(--line); border-radius: 8px; font-size: 14px"
              >
                Permintaan terkait paket: <strong>{{ $referencedPackage->nama_paket }}</strong>
              </div>
            @endif
            <div class="form-grid">
              <label
                >Nama <span style="color: #dc2626">*</span
                ><input
                  name="nama"
                  required
                  value="{{ old('nama') }}"
                  placeholder="Nama lengkap"
              />@error('nama')
                  <div class="form-error">{{ $message }}</div>
                @enderror</label
              ><label
                >No. WhatsApp <span style="color: #dc2626">*</span
                ><input
                  name="no_hp"
                  required
                  inputmode="numeric"
                  value="{{ old('no_hp') }}"
                  placeholder="08xxxxxxxxxx"
              />@error('no_hp')
                  <div class="form-error">{{ $message }}</div>
                @enderror</label
              ><label class="full"
                >Jenis Permintaan <span style="color: #dc2626">*</span>
                <select name="jenis_permintaan" required>
                  <option value="">Pilih jenis</option>
                  <option value="custom_trip" @selected(old('jenis_permintaan') === 'custom_trip')>Custom Trip</option>
                  <option value="carter" @selected(old('jenis_permintaan') === 'carter')>Carter (Sewa Kendaraan)</option>
                  <option value="lainnya" @selected(old('jenis_permintaan') === 'lainnya')>Lainnya</option>
                </select>
                @error('jenis_permintaan')
                  <div class="form-error">{{ $message }}</div>
                @enderror
              </label
              ><label
                >Destinasi / Rute <span style="color: #dc2626">*</span
                ><input
                  name="destinasi_rute"
                  required
                  value="{{ old('destinasi_rute') }}"
                  placeholder="Contoh: Bromo, Malang, Jogja atau rute antar kota"
              />@error('destinasi_rute')
                  <div class="form-error">{{ $message }}</div>
                @enderror</label
              ><label
                >Tanggal Berangkat <span style="color: #dc2626">*</span
                ><input
                  name="tanggal_berangkat"
                  type="date"
                  required
                  value="{{ old('tanggal_berangkat') }}"
              />@error('tanggal_berangkat')
                  <div class="form-error">{{ $message }}</div>
                @enderror</label
              ><label
                >Jumlah Peserta / Penumpang <span style="color: #dc2626">*</span
                ><input
                  name="jumlah_peserta"
                  type="number"
                  min="1"
                  value="{{ old('jumlah_peserta', 5) }}"
                  required
              />@error('jumlah_peserta')
                  <div class="form-error">{{ $message }}</div>
                @enderror</label
              ><label
                >Durasi<input
                  name="durasi"
                  value="{{ old('durasi') }}"
                  placeholder="Contoh: 2 hari 1 malam / 12 jam"
              />@error('durasi')
                  <div class="form-error">{{ $message }}</div>
                @enderror</label
              ><label class="full"
                >Opsi Makan
                <select name="opsi_makan">
                  <option value="">Tidak ditentukan</option>
                  <option value="include" @selected(old('opsi_makan') === 'include')>Include Makan</option>
                  <option value="exclude" @selected(old('opsi_makan') === 'exclude')>Exclude Makan</option>
                  <option value="discuss" @selected(old('opsi_makan') === 'discuss')>Bisa dibicarakan</option>
                </select>
                @error('opsi_makan')
                  <div class="form-error">{{ $message }}</div>
                @enderror
              </label
              ><label class="full"
                >Detail Kebutuhan<textarea
                  name="detail_kebutuhan"
                  rows="6"
                  placeholder="Tulis kebutuhan: jenis kendaraan (Hiace/Elf/Bus), hotel, itinerary, jam keberangkatan, atau permintaan lainnya..."
                >{{ old('detail_kebutuhan') }}</textarea
              >@error('detail_kebutuhan')
                  <div class="form-error">{{ $message }}</div>
                @enderror</label
              >
            </div>

            @auth
              {{-- klik = cek validasi dulu, lalu buka modal konfirmasi berisi ringkasan --}}
              <button
                class="btn btn-primary"
                type="submit"
                id="customSubmitBtn"
                data-modal-open="modal-confirm"
                data-confirm="Kirim permintaan custom trip kamu sekarang?"
                data-confirm-label="Ya, Kirim Permintaan"
              >
                Kirim Permintaan <i data-lucide="arrow-right"></i>
              </button>
            @else
              <div
                style="margin-top: 16px; padding: 12px 14px; background: var(--brand-soft, #f7f8f9); border: 1px solid var(--line); border-radius: 8px; font-size: 14px"
              >
                Kamu perlu masuk dulu sebelum mengirim permintaan custom trip.
              </div>
              <a class="btn btn-primary" href="{{ route('login') }}" style="margin-top: 14px">
                Masuk untuk Kirim Permintaan <i data-lucide="arrow-right"></i>
              </a>
            @endauth
          </form>
          <div class="photo-panel">
            <img
              src="https://images.unsplash.com/photo-1522199873717-bc67b1a5e32b?auto=format&fit=crop&w=1600&q=80"
              alt="Custom Travel"
              loading="lazy" decoding="async" data-shimmer
            />
          </div>
        </div>
      </section>
    </main>

    <script>
        // Ringkasan isi form ditampilkan di modal konfirmasi sebelum benar-benar dikirim.
        (function () {
            var form = document.getElementById('form-custom-request');
            var btn = document.getElementById('customSubmitBtn');
            if (!form || !btn) return;

            var jenisLabels = {
                custom_trip: 'Custom Trip',
                carter: 'Carter (Sewa Kendaraan)',
                lainnya: 'Lainnya',
            };
            var makanLabels = {
                include: 'Include Makan',
                exclude: 'Exclude Makan',
                discuss: 'Bisa dibicarakan',
            };

            function valueOf(name) {
                var field = form.elements.namedItem(name);
                var value = field ? String(field.value || '').trim() : '';
                return value === '' ? '-' : value;
            }

            btn.addEventListener('click', function (event) {
                // Validasi browser dulu — kalau ada yang kosong, tampilkan
                // errornya dan jangan buka modal konfirmasi.
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                    form.reportValidity();
                    return;
                }

                var tanggal = valueOf('tanggal_berangkat');
                if (tanggal !== '-') {
                    var parsed = new Date(tanggal + 'T00:00:00');
                    if (!isNaN(parsed.getTime())) {
                        tanggal = parsed.toLocaleDateString('id-ID', {
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric',
                        });
                    }
                }

                var jenis = valueOf('jenis_permintaan');
                var makan = valueOf('opsi_makan');

                btn.setAttribute(
                    'data-confirm',
                    [
                        'Kirim permintaan ini ke tim Bramjono?',
                        'Nama: ' + valueOf('nama'),
                        'WhatsApp: ' + valueOf('no_hp'),
                        'Jenis: ' + (jenisLabels[jenis] || jenis),
                        'Destinasi / Rute: ' + valueOf('destinasi_rute'),
                        'Berangkat: ' + tanggal,
                        'Peserta: ' + valueOf('jumlah_peserta') + ' orang',
                        'Durasi: ' + valueOf('durasi'),
                        'Opsi makan: ' + (makanLabels[makan] || 'Tidak ditentukan'),
                        'Detail: ' + valueOf('detail_kebutuhan'),
                    ].join('\n')
                );
            });
        })();
    </script>
@endsection
