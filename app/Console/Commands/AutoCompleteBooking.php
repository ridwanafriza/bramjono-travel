<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Notifications\DpReminderNotification;
use Illuminate\Console\Command;

/**
 * Auto-complete pesanan: booking berstatus "disetujui" yang jadwal pulangnya
 * sudah lewat otomatis diubah jadi "selesai".
 *
 * Kenapa harian: tanggal_pulang adalah tanggal kembali trip, jadi pesanan
 * baru benar-benar selesai SETELAH hari itu berlalu (bukan di hari H-nya).
 * Dijadwalkan tiap 00:05 di routes/console.php.
 *
 * Booking lain tidak disentuh:
 * - menunggu_verifikasi / ditolak / dibatalkan -> biarkan admin yang urus
 * - selesai -> sudah final, tidak dikirim notif dobel (anti-dobel via kind)
 */
class AutoCompleteBooking extends Command
{
    protected $signature = 'booking:auto-complete';

    protected $description = 'Tandai pesanan "disetujui" menjadi "selesai" setelah tanggal pulang lewat';

    public function handle(): int
    {
        $today = today()->toDateString();

        $bookings = Booking::query()
            ->with(['user', 'schedule.package'])
            ->where('status_booking', 'disetujui')
            ->whereNotNull('schedule_id')
            ->whereHas('schedule', function ($query) use ($today) {
                $query->whereDate('tanggal_pulang', '<', $today);
            })
            ->get();

        $completed = 0;
        $skipped = 0;

        foreach ($bookings as $booking) {
            if (! $booking->user) {
                $skipped++;

                continue;
            }

            $booking->status_booking = 'selesai';
            $booking->save();

            // kursi tetap ditahan (selesai masih ada di STATUS_MENAHAN_KURSI),
            // jadi status jadwal tidak berubah — tidak perlu syncStatus().

            if (! $this->sudahDikirim($booking)) {
                $booking->user->notify(new DpReminderNotification(
                    $booking,
                    DpReminderNotification::KIND_SELESAI
                ));
            }

            $completed++;
        }

        $this->info("Auto-complete: {$completed} pesanan diselesaikan, {$skipped} dilewati.");

        return self::SUCCESS;
    }

    /** Penanda anti-dobel di tabel notifications (sama seperti RemindDp). */
    private function sudahDikirim(Booking $booking): bool
    {
        return $booking->user->notifications()
            ->where('type', DpReminderNotification::class)
            ->where('data->kind', DpReminderNotification::KIND_SELESAI)
            ->where('data->booking_id', $booking->id)
            ->exists();
    }
}
