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
          <div class="cards services" style="margin-bottom: 30px">
            <a class="card service" href="{{ route('packages.carter') }}">
              <div class="service-icon"><i data-lucide="car-front"></i></div>
              <h3>Carter</h3>
              <p>Sewa kendaraan dengan supir untuk kebutuhan perjalanan sesuai keinginan.</p>
              <span>Lihat Detail</span>
            </a>
            <a class="card service" href="#form-custom">
              <div class="service-icon"><i data-lucide="route"></i></div>
              <h3>Custom Trip</h3>
              <p>Rencanakan itinerary, kendaraan, hotel, dan makan sesuai kebutuhanmu.</p>
              <span>Ajukan Permintaan</span>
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
                  />
                </div>
                <div class="card-body">
                  <span class="badge orange">Custom Travel</span>
                  <h3>{{ $package->nama_paket }}</h3>
                  <p>Custom Travel (Custom Trip & Carter) · Dapat disesuaikan dengan kebutuhan • {{ $package->opsi_makan_label }}</p>
                  <strong>Rp {{ number_format($package->harga_per_orang, 0, ',', '.') }} <small>/orang (estimasi)</small></strong>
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
            onsubmit="
              return submitDemoForm(
                event,
                'Permintaan Custom Travel (Custom Trip/Carter) berhasil dikirim. Tim kami akan menghubungi kamu.',
              );
            "
          >
            <h2>Ajukan Custom Trip / Carter</h2>
            <p class="muted">
              Isi kebutuhan perjalananmu. Bisa request kendaraan (Carter) atau full Custom Trip (kendaraan, hotel, itinerary, makan).
            </p>
            <div class="form-grid">
              <label>Nama<input required placeholder="Nama lengkap" /></label
              ><label
                >No. WhatsApp<input
                  required
                  placeholder="08xxxxxxxxxx" /></label
              ><label class="full"
                >Jenis Permintaan
                <select required>
                  <option value="">Pilih jenis</option>
                  <option>Custom Trip</option>
                  <option>Carter (Sewa Kendaraan)</option>
                  <option>Lainnya</option>
                </select>
              </label
              ><label
                >Destinasi / Rute<input
                  required
                  placeholder="Contoh: Bromo, Malang, Jogja atau rute antar kota" /></label
              ><label>Tanggal Berangkat<input type="date" required /></label
              ><label
                >Jumlah Peserta / Penumpang<input
                  type="number"
                  min="1"
                  value="5"
                  required /></label
              ><label
                >Durasi<input placeholder="Contoh: 2 hari 1 malam / 12 jam" /></label
              ><label class="full"
                >Opsi Makan
                <select>
                  <option value="">Tidak ditentukan</option>
                  <option>Include Makan</option>
                  <option>Exclude Makan</option>
                  <option>Bisa dibicarakan</option>
                </select>
              </label
              ><label class="full"
                >Detail Kebutuhan<textarea
                  rows="6"
                  placeholder="Tulis kebutuhan: jenis kendaraan (Hiace/Elf/Bus), hotel, itinerary, jam keberangkatan, atau permintaan lainnya..."
                ></textarea>
              </label>
            </div>
            <button class="btn btn-primary" type="submit">
              Kirim Permintaan <i data-lucide="arrow-right"></i>
            </button>
          </form>
          <div class="photo-panel">
            <img
              src="https://images.unsplash.com/photo-1522199873717-bc67b1a5e32b?auto=format&fit=crop&w=1600&q=80"
              alt="Custom Travel"
            />
          </div>
        </div>
      </section>
    </main>
@endsection
