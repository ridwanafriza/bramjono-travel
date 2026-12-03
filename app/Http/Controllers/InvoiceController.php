<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    /**
     * Cetak Invoice / E-Ticket PDF untuk satu pesanan (poin #6).
     *
     * Boleh dibuka oleh pemilik pesanan itu sendiri, atau oleh admin /
     * superadmin (untuk ditunjukkan saat verifikasi lapangan). Selain itu 403.
     *
     * Ringkasan dihitung di sini supaya view PDF tidak perlu tahu soal
     * pembayaran — view cukup menampilkan apa yang diterima.
     */
    public function show(Booking $booking): Response
    {
        $user = auth()->user();

        abort_unless(
            $user !== null && ($user->id === $booking->user_id || $user->isAdmin() || $user->isSuperadmin()),
            403
        );

        $booking->load(['schedule.package', 'user', 'peserta']);

        $pdf = Pdf::loadView('booking.invoice', [
            'booking' => $booking,
            'dibayar' => (float) ($booking->nominal_bayar ?? 0),
            'sisa' => $booking->sisaPelunasan(),
        ])->setPaper('a4');

        // Nama file mengikuti kode pesanan supaya gampang dicari lagi.
        return $pdf->download("invoice-{$booking->kode()}.pdf");
    }
}
