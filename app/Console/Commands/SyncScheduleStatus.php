<?php

namespace App\Console\Commands;

use App\Models\Schedule;
use Illuminate\Console\Command;

/**
 * Sinkronisasi status SEMUA jadwal dengan jumlah kursi terisi.
 *
 * Sebagian besar perubahan status sudah dilakukan langsung oleh controller
 * (lihat Schedule::syncStatus). Command ini jadi jaring pengaman: memperbaiki
 * jadwal yang statusnya menyimpang — mis. karena insert langsung ke database,
 * booking yang dihapus manual, atau kuota yang diubah lewat phpMyAdmin.
 *
 * Dijadwalkan harian di routes/console.php.
 */
class SyncScheduleStatus extends Command
{
    protected $signature = 'schedule:sync-status';

    protected $description = 'Hitung ulang status semua jadwal (tersedia / hampir_penuh / penuh) dari booking yang menahan kursi';

    public function handle(): int
    {
        $changed = 0;
        $checked = 0;

        // jadwal "dibatalkan" dilewati di dalam syncStatus() sendiri
        Schedule::query()->orderBy('id')->chunkById(200, function ($schedules) use (&$changed, &$checked) {
            foreach ($schedules as $schedule) {
                $checked++;

                if ($schedule->syncStatus()) {
                    $changed++;
                    $this->line(sprintf(
                        '  #%d %s -> %s (%d/%d kursi)',
                        $schedule->id,
                        $schedule->package?->nama_paket ?? 'tanpa paket',
                        $schedule->status_label,
                        $schedule->kursi_terisi,
                        $schedule->kuota_kursi,
                    ));
                }
            }
        });

        $this->info("Sinkron status jadwal: {$checked} diperiksa, {$changed} diubah.");

        return self::SUCCESS;
    }
}
