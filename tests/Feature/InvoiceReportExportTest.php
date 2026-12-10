<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Schedule;
use App\Models\TravelPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Poin #6 — cetak Invoice/E-Ticket (dompdf) + ekspor laporan admin.
 *
 * Invoice: hanya pemilik pesanan (atau admin) yang boleh mengunduh.
 * Laporan: khusus panel admin, tersedia dalam PDF (dompdf) dan CSV (Excel).
 */
class InvoiceReportExportTest extends TestCase
{
    use RefreshDatabase;

    private function makeBooking(User $owner, array $overrides = []): Booking
    {
        $package = TravelPackage::create([
            'nama_paket' => 'Paket Uji Laporan',
            'kategori' => 'open_trip',
            'harga_per_orang' => 500000,
            'is_active' => true,
        ]);

        $schedule = Schedule::create([
            'package_id' => $package->id,
            'tanggal_berangkat' => now()->addMonth()->toDateString(),
            'tanggal_pulang' => now()->addMonth()->addDays(3)->toDateString(),
            'kuota_kursi' => 20,
            'status' => 'tersedia',
        ]);

        return Booking::forceCreate(array_merge([
            'user_id' => $owner->id,
            'schedule_id' => $schedule->id,
            'package_id' => $package->id,
            'nama_pemesan' => 'Peserta Uji',
            'no_hp_pemesan' => '081234567890',
            'email_pemesan' => 'uji@example.com',
            'catatan_tambahan' => 'Tolong jemput di stasiun.',
            'jumlah_peserta' => 3,
            'total_harga' => 1500000,
            'status_pembayaran' => 'dp',
            'nominal_bayar' => 750000,
            'status_booking' => 'disetujui',
        ], $overrides));
    }

    // ---------------------------------------------------------------- invoice

    public function test_owner_can_download_invoice_pdf(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $booking = $this->makeBooking($customer);

        $response = $this->actingAs($customer)->get(route('booking.invoice', $booking));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString('invoice-BRM-00001.pdf', $disposition);

        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_invoice_contains_booking_code(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $booking = $this->makeBooking($customer);

        $content = (string) $this->actingAs($customer)->get(route('booking.invoice', $booking))
            ->getContent();

        // stream PDF terkompresi, jadi teks di dalamnya tidak bisa dicari
        // langsung — yang dicek adalah header PDF + isi view yang dirender
        $this->assertStringStartsWith('%PDF', $content);

        $html = view('booking.invoice', [
            'booking' => $booking->load(['schedule.package', 'user']),
            'dibayar' => (float) ($booking->nominal_bayar ?? 0),
            'sisa' => $booking->sisaPelunasan(),
        ])->render();

        $this->assertStringContainsString('BRM-00001', $html);
        $this->assertStringContainsString('INVOICE / E-TICKET', $html);
    }

    public function test_another_customer_cannot_download_invoice(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);
        $booking = $this->makeBooking($owner);

        $this->actingAs($other)
            ->get(route('booking.invoice', $booking))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_for_invoice(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $booking = $this->makeBooking($customer);

        $this->get(route('booking.invoice', $booking))->assertRedirect(route('login'));
    }

    public function test_admin_can_download_any_invoice(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $booking = $this->makeBooking($customer);
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)
            ->get(route('booking.invoice', $booking))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    // ---------------------------------------------------------------- laporan
    // ===== 7 test laporan NONAKTIF (fitur laporan dimatikan sementara, Des 2026) =====
    // Jangan dihapus — aktifkan kembali bersama route admin.reports.* di routes/web.php.

    // public function test_admin_can_open_report_page(): void
    // {
    //     $customer = User::factory()->create(['role' => 'customer']);
    //     $booking = $this->makeBooking($customer);
    //     $admin = User::factory()->create(['role' => 'administrator']);
    //
    //     $this->actingAs($admin)
    //         ->get(route('admin.reports.index'))
    //         ->assertOk()
    //         ->assertSee($booking->kode())
    //         ->assertSee('Laporan Pemesanan');
    // }

    // public function test_customer_cannot_open_report_page(): void
    // {
    //     $customer = User::factory()->create(['role' => 'customer']);
    //
    //     $this->actingAs($customer)
    //         ->get(route('admin.reports.index'))
    //         ->assertForbidden();
    // }

    // public function test_report_pdf_export_returns_pdf_file(): void
    // {
    //     $customer = User::factory()->create(['role' => 'customer']);
    //     $booking = $this->makeBooking($customer);
    //     $admin = User::factory()->create(['role' => 'administrator']);
    //
    //     $response = $this->actingAs($admin)->get(route('admin.reports.pdf'));
    //
    //     $response->assertOk()
    //         ->assertHeader('content-type', 'application/pdf');
    //
    //     $disposition = (string) $response->headers->get('content-disposition');
    //     $this->assertStringContainsString('laporan-pemesanan-', $disposition);
    //     $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    //
    //     // isi laporan dicek lewat view-nya (stream PDF terkompresi)
    //     $html = view('admin.reports.pdf', [
    //         'bookings' => collect([$booking]),
    //         'summary' => ['jumlah' => 1, 'nilai' => 1500000, 'peserta' => 3],
    //         'bookingFrom' => '',
    //         'bookingTo' => '',
    //         'status' => '',
    //         'payment' => '',
    //         'statusOptions' => [],
    //         'paymentOptions' => [],
    //     ])->render();
    //
    //     $this->assertStringContainsString($booking->kode(), $html);
    //     $this->assertStringContainsString('LAPORAN PEMESANAN', $html);
    // }

    // public function test_report_csv_export_contains_rows_and_header(): void
    // {
    //     $customer = User::factory()->create(['role' => 'customer']);
    //     $booking = $this->makeBooking($customer);
    //     $admin = User::factory()->create(['role' => 'administrator']);
    //
    //     $response = $this->actingAs($admin)->get(route('admin.reports.csv'));
    //
    //     $response->assertOk();
    //
    //     $csv = (string) $response->streamedContent();
    //
    //     $this->assertStringContainsString('Kode Booking', $csv);
    //     $this->assertStringContainsString($booking->kode(), $csv);
    //     $this->assertStringContainsString('Peserta Uji', $csv);
    // }

    // public function test_report_csv_respects_status_filter(): void
    // {
    //     $customer = User::factory()->create(['role' => 'customer']);
    //     $approved = $this->makeBooking($customer, ['status_booking' => 'disetujui']);
    //     $rejected = $this->makeBooking($customer, ['status_booking' => 'ditolak']);
    //     $admin = User::factory()->create(['role' => 'administrator']);
    //
    //     $csv = (string) $this->actingAs($admin)
    //         ->get(route('admin.reports.csv', ['status' => 'disetujui']))
    //         ->streamedContent();
    //
    //     $this->assertStringContainsString($approved->kode(), $csv);
    //     $this->assertStringNotContainsString($rejected->kode(), $csv);
    // }

    // public function test_report_csv_respects_date_range_filter(): void
    // {
    //     $customer = User::factory()->create(['role' => 'customer']);
    //     $booking = $this->makeBooking($customer);
    //     $admin = User::factory()->create(['role' => 'administrator']);
    //
    //     $csv = (string) $this->actingAs($admin)
    //         ->get(route('admin.reports.csv', [
    //             'booking_from' => now()->addDay()->toDateString(),
    //             'booking_to' => now()->addDays(2)->toDateString(),
    //         ]))
    //         ->streamedContent();
    //
    //     // booking dibuat hari ini, jadi jatuh di luar rentang filter
    //     $this->assertStringContainsString('Kode Booking', $csv);
    //     $this->assertStringNotContainsString($booking->kode(), $csv);
    // }

    // public function test_report_page_shows_summary_for_filtered_data(): void
    // {
    //     $customer = User::factory()->create(['role' => 'customer']);
    //     $this->makeBooking($customer, ['jumlah_peserta' => 4, 'total_harga' => 2000000]);
    //     $admin = User::factory()->create(['role' => 'administrator']);
    //
    //     $this->actingAs($admin)
    //         ->get(route('admin.reports.index'))
    //         ->assertOk()
    //         ->assertSee('Jumlah Pesanan')
    //         ->assertSee('Total Peserta')
    //         ->assertSee('4 orang')
    //         ->assertSee('Rp 2.000.000');
    // }
}
