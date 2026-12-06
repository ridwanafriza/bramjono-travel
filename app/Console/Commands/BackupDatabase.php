<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * KEAMANAN — backup database (audit Des 2026).
 *
 * Sebelum perintah ini tidak ada mekanisme backup sama sekali: satu disk
 * mati / ketimpa / ransomware = seluruh data pemesanan hilang.
 *
 * Pakai mysqldump (MySQL/MariaDB) lalu kompres dengan zlib bawaan PHP —
 * tidak butuh program gzip terpisah, jadi jalan di Windows maupun Linux.
 *
 * Cara pakai:
 *   php artisan db:backup                 -> dump ke storage/app/backups/*.sql.gz
 *   php artisan db:backup --days=30       -> simpan30 hari (default7 hari)
 *
 * Produksi pasang cron harian (satu baris, sama seperti command lain):
 *   30 1 * * * php /path/ke/artisan db:backup --quiet
 *
 * Kalau binary mysqldump tidak ada di PATH, set MYSQL_DUMP_PATH di .env
 * menuju lokasi binary (mis. C:\xampp\mysql\bin\mysqldump.exe).
 */
class BackupDatabase extends Command
{
    protected $signature = 'db:backup
        {--days=7 : Hapus backup yang lebih tua dari N hari}
        {--path= : Folder tujuan (default storage/app/backups)}';

    protected $description = 'Backup database ke file SQL terkompresi (gzip) dan hapus backup lama';

    public function handle(): int
    {
        $connection = config('database.default');
        $config = config("database.connections.$connection") ?? [];
        $driver = $config['driver'] ?? '';

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->error("Driver database '{$driver}' belum didukung (hanya mysql/mariadb).");

            return self::FAILURE;
        }

        $directory = $this->option('path') ?: storage_path('app/backups');

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            $this->error("Folder tujuan tidak bisa dibuat: {$directory}");

            return self::FAILURE;
        }

        $target = $directory.'/backup-'.date('Y-m-d_H-i-s').'.sql.gz';
        // lewat config, bukan env(): saat `config:cache` aktif env() kosong di produksi
        $binary = $config['dump_path'] ?? 'mysqldump';

        // MYSQL_PWD lewat env supaya password tidak muncul di daftar proses.
        $command = [
            $binary,
            '--host='.($config['host'] ?? '127.0.0.1'),
            '--port='.($config['port'] ?? '3306'),
            '--user='.($config['username'] ?? 'root'),
            '--single-transaction', // konsisten tanpa lock tabel
            '--quick',
            '--no-tablespaces',
            $config['database'] ?? '',
        ];

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        // getenv() (bukan $_ENV — di Windows $_ENV sering kosong) supaya anak
        // proses tetap punya PATH/SystemRoot; MYSQL_PWD dipasang di sini
        // supaya password tidak muncul di daftar proses.
        $environment = getenv();
        $environment = is_array($environment) ? $environment : [];
        $environment['MYSQL_PWD'] = (string) ($config['password'] ?? '');

        $process = @proc_open($command, $descriptors, $pipes, null, $environment);

        if (! is_resource($process)) {
            $this->error("Gagal menjalankan '{$binary}'. Pastikan mysqldump ada di PATH atau set MYSQL_DUMP_PATH di .env.");

            return self::FAILURE;
        }

        fclose($pipes[0]);

        // Kompres langsung dari pipe mysqldump -> file .sql.gz (hemat disk).
        $gzip = gzopen($target, 'wb6');

        if ($gzip === false) {
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
            $this->error("Tidak bisa menulis file: {$target}");

            return self::FAILURE;
        }

        // Disk penuh membuat gzwrite gagal tapi mysqldump tetap exit 0; tanpa cek
        // ini backup rusak dilaporkan "berhasil". Pipe tetap dibaca sampai habis
        // supaya mysqldump tidak menggantung di proc_close.
        $writeFailed = false;

        while (! feof($pipes[1])) {
            $chunk = fread($pipes[1], 1024 * 512);

            if ($chunk !== false && $chunk !== '' && ! $writeFailed) {
                $writeFailed = gzwrite($gzip, $chunk) === false;
            }
        }

        $closed = gzclose($gzip);
        fclose($pipes[1]);

        $stderr = trim((string) stream_get_contents($pipes[2]));
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($writeFailed || ! $closed) {
            @unlink($target);
            $this->error("Gagal menulis file backup (disk penuh?): {$target}");

            return self::FAILURE;
        }

        if ($exitCode !== 0) {
            @unlink($target);
            $this->error("mysqldump gagal (kode {$exitCode})".($stderr !== '' ? ": {$stderr}" : '.'));

            return self::FAILURE;
        }

        $size = is_file($target) ? filesize($target) : 0;
        $this->info('Backup berhasil: '.$target.' ('.round($size / 1024, 1).' KB)');

        $this->prune($directory, (int) $this->option('days'));

        return self::SUCCESS;
    }

    /**
     * Hapus backup lama sesuai --days (hanya file pola backup-*.sql.gz).
     */
    private function prune(string $directory, int $days): void
    {
        if ($days < 1) {
            return;
        }

        $cutoff = time() - ($days * 86400);
        $removed = 0;

        foreach (glob($directory.'/backup-*.sql.gz') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < $cutoff) {
                $removed += unlink($file) ? 1 : 0;
            }
        }

        $this->info($removed > 0
            ? "Menghapus {$removed} backup lama (lebih dari {$days} hari)."
            : 'Tidak ada backup lama yang perlu dihapus.');
    }
}
