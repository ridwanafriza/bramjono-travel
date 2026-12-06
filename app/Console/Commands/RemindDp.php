<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\User;
use App\Notifications\DpReminderNotification;
use Illuminate\Console\Command;

/**
 * Pengingat pelunasan DP, jalan tiap hari 09:00 (routes/console.php).
 * H-3 & H-2 kirim notif bell + email. H-1 yang belum lunas dibatalkan
 * otomatis — kursi lepas, customer + admin dikabari.
 *
 * Command yang sama juga membatalkan booking "menunggu_verifikasi" yang
 * tak kunjung diverifikasi admin dalam 3 hari, supaya kursi tidak tertahan
 * selamanya oleh pesanan yang tak pernah diproses.
 */
class RemindDp extends Command
{
    private const BATAS_VERIFIKASI_HARI = 3;

    protected $signature = 'booking:remind-dp';

    protected $description = 'Kirim pengingat pelunasan DP (H-3 & H-2) dan hanguskan booking telat (H-1)';

    public function handle(): int
    {
        $today = today();

        $bookings = Booking::query()
            ->with(['user', 'schedule.package'])
            ->where('status_pembayaran', 'dp')
            ->where('status_booking', 'disetujui')
            ->whereNotNull('schedule_id')
            ->get();

        $reminded = 0;
        $hangus = 0;
        $skipped = 0;

        foreach ($bookings as $booking) {
            $hari = $booking->hariKeberangkatan();

            // custom travel tanpa jadwal fix — tidak ada acuan H-x
            if ($hari === null || ! $booking->user) {
                continue;
            }

            // bukti sudah diunggah, tunggu verifikasi admin — jangan diganggu
            $menungguVerifikasi = $booking->pelunasan()
                ->where('status', 'menunggu_verifikasi')
                ->exists();

            if ($menungguVerifikasi) {
                $skipped++;

                continue;
            }

            // Data lama: DP yang nominalnya sudah menutup total berarti lunas.
            // Jangan sampai dibatalkan otomatis hanya karena statusnya masih 'dp'.
            if ($booking->sisaPelunasan() <= 0) {
                $booking->status_pembayaran = 'lunas';
                $booking->save();
                $skipped++;

                continue;
            }

            // lewat batas (H-1 atau lebih dekat) = hangus
            if ($hari <= 1) {
                $this->hangus($booking);
                $hangus++;

                continue;
            }

            $kind = match ($hari) {
                3 => DpReminderNotification::KIND_H3,
                2 => DpReminderNotification::KIND_H2,
                default => null,
            };

            if ($kind === null || $this->sudahDikirim($booking, $kind)) {
                continue;
            }

            $booking->user->notify(new DpReminderNotification($booking, $kind));
            $reminded++;
        }

        $this->info("Reminder DP: {$reminded} terkirim, {$hangus} hangus, {$skipped} ditahan (menunggu verifikasi).");

        $kedaluwarsa = $this->batalkanKedaluwarsa();
        $this->info("Booking kedaluwarsa: {$kedaluwarsa} dibatalkan (menunggu verifikasi > ".self::BATAS_VERIFIKASI_HARI.' hari).');

        return self::SUCCESS;
    }

    /**
     * Booking "menunggu_verifikasi" yang lebih tua dari batas diverifikasi
     * dibatalkan otomatis supaya kursi kembali ke kuota.
     */
    private function batalkanKedaluwarsa(): int
    {
        $bookings = Booking::query()
            ->with(['user', 'schedule.package'])
            ->where('status_booking', 'menunggu_verifikasi')
            ->where('created_at', '<=', now()->subDays(self::BATAS_VERIFIKASI_HARI))
            ->get();

        foreach ($bookings as $booking) {
            $booking->status_booking = 'dibatalkan';
            $booking->alasan_penolakan = 'Pesanan tidak diverifikasi admin dalam '.self::BATAS_VERIFIKASI_HARI.' hari — dibatalkan otomatis oleh sistem.';
            $booking->save();

            $booking->schedule?->syncStatus();

            $booking->user?->notify(new DpReminderNotification(
                $booking,
                DpReminderNotification::KIND_KEDALUWARSA
            ));

            User::whereIn('role', ['administrator', 'admin', 'superadmin'])
                ->get()
                ->each(fn (User $admin) => $admin->notify(new DpReminderNotification(
                    $booking,
                    DpReminderNotification::KIND_KEDALUWARSA_ADMIN
                )));
        }

        return $bookings->count();
    }

    /** Cek penanda anti-dobel di tabel notifications. */
    private function sudahDikirim(Booking $booking, string $kind): bool
    {
        return $booking->user->notifications()
            ->where('type', DpReminderNotification::class)
            ->where('data->kind', $kind)
            ->where('data->booking_id', $booking->id)
            ->exists();
    }

    /**
     * Batalkan booking yang telat bayar. Kursinya otomatis kembali
     * karena kolom Terisi dihitung ulang dari booking aktif.
     */
    private function hangus(Booking $booking): void
    {
        $booking->status_booking = 'dibatalkan';
        $booking->alasan_penolakan = 'Pelunasan DP melewati batas (H-2) — dibatalkan otomatis oleh sistem.';
        $booking->save();

        // kursi dilepas kembali -> status jadwal disinkronkan
        $booking->schedule?->syncStatus();

        $booking->user->notify(new DpReminderNotification(
            $booking,
            DpReminderNotification::KIND_HANGUS
        ));

        // kabari semua admin
        User::whereIn('role', ['administrator', 'admin', 'superadmin'])
            ->get()
            ->each(fn (User $admin) => $admin->notify(new DpReminderNotification(
                $booking,
                DpReminderNotification::KIND_HANGUS_ADMIN
            )));
    }
}
