<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi DP: pengingat H-3/H-2, booking hangus, pelunasan lunas/ditolak.
 * Dikirim ke bell (database) sekaligus email. data.kind + data.booking_id
 * dipakai command booking:remind-dp biar tidak kirim dobel.
 */
class DpReminderNotification extends Notification
{
    use Queueable;

    public const KIND_H3 = 'h3';

    public const KIND_H2 = 'h2';

    public const KIND_HANGUS = 'hangus';

    public const KIND_HANGUS_ADMIN = 'hangus_admin';

    public const KIND_LUNAS = 'lunas';

    public const KIND_PELUNASAN_DITOLAK = 'pelunasan_ditolak';

    public const KIND_SELESAI = 'selesai';

    public const KIND_BATAL = 'batal';

    public const KIND_KEDALUWARSA = 'kedaluwarsa';

    public const KIND_KEDALUWARSA_ADMIN = 'kedaluwarsa_admin';

    public Booking $booking;

    public string $kind;

    public string $title;

    public string $message;

    public string $subject;

    public ?string $url;

    public function __construct(Booking $booking, string $kind)
    {
        $this->booking = $booking;
        $this->kind = $kind;

        $kode = $booking->kode();
        $paket = $booking->schedule?->package?->nama_paket ?? 'paket travel';
        $berangkat = $booking->schedule?->tanggal_berangkat;
        $tanggal = $berangkat?->format('d M Y');
        $sisa = number_format($booking->sisaPelunasan(), 0, ',', '.');
        $deadline = $berangkat?->copy()->subDays(2)->format('d M Y');
        $alasan = $booking->alasan_penolakan ?: '-';

        [$this->title, $this->message, $this->subject, $this->url] = match ($kind) {
            self::KIND_H3 => [
                'Pengingat Pelunasan DP (H-3)',
                "Jadwal berangkat {$tanggal} (H-3). Sisa pelunasan Rp {$sisa} untuk pesanan {$kode} ({$paket}). ".
                "Batas pelunasan {$deadline} (H-2) — lewat dari itu pesanan otomatis dibatalkan dan DP hangus.",
                "Pengingat Pelunasan DP — {$kode} (H-3)",
                route('booking.payRemaining', $booking),
            ],
            self::KIND_H2 => [
                'Hari Ini Batas Pelunasan DP (H-2)',
                "Sisa pelunasan Rp {$sisa} untuk pesanan {$kode} ({$paket}) dengan jadwal berangkat {$tanggal}. ".
                'Hari ini batas pelunasan (H-2)! Mulai H-1 pesanan otomatis dibatalkan dan DP hangus.',
                "Batas Pelunasan Hari Ini — {$kode} (H-2)",
                route('booking.payRemaining', $booking),
            ],
            self::KIND_HANGUS => [
                'Pesanan Dibatalkan — DP Hangus',
                "Pelunasan melewati batas H-2, pesanan {$kode} ({$paket}) dengan jadwal {$tanggal} ".
                'otomatis dibatalkan. DP dianggap hangus sesuai ketentuan. Hubungi admin bila ada pertanyaan.',
                "Pesanan {$kode} Dibatalkan — DP Hangus",
                route('booking.history'),
            ],
            self::KIND_HANGUS_ADMIN => [
                'Booking Hangus Otomatis (DP)',
                "Pesanan {$kode} ({$paket}) jadwal {$tanggal} dibatalkan otomatis karena sisa pelunasan ".
                "Rp {$sisa} tidak diterima sampai batas H-2. Kursi sudah dilepas kembali ke kuota.",
                "Booking Hangus Otomatis — {$kode}",
                route('admin.bookings.detail', $booking),
            ],
            self::KIND_LUNAS => [
                'Pembayaran Lunas ✅',
                "Bukti pelunasan pesanan {$kode} ({$paket}) telah diverifikasi admin. Status pembayaran: Lunas. Terima kasih!",
                "Pembayaran Lunas — {$kode}",
                route('booking.history'),
            ],
            self::KIND_PELUNASAN_DITOLAK => [
                'Bukti Pelunasan Ditolak',
                "Bukti pelunasan pesanan {$kode} ditolak. Silakan hubungi admin untuk informasi lebih lanjut.",
                "Bukti Pelunasan Ditolak — {$kode}",
                route('booking.history'),
            ],
            self::KIND_SELESAI => [
                'Pesanan Selesai ✅',
                "Trip pesanan {$kode} ({$paket}) dengan jadwal {$tanggal} sudah selesai. ".
                'Terima kasih sudah berpergian bersama Bramjono Transwisata!',
                "Pesanan Selesai — {$kode}",
                route('booking.history'),
            ],
            self::KIND_BATAL => [
                'Pesanan Dibatalkan ❌',
                "Pesanan {$kode} ({$paket}) dengan jadwal {$tanggal} dibatalkan oleh admin. ".
                "Alasan: {$alasan}. Kursi yang ditahan sudah dikembalikan ke kuota. ".
                'Hubungi admin bila ada pertanyaan.',
                "Pesanan {$kode} Dibatalkan",
                route('booking.history'),
            ],
            self::KIND_KEDALUWARSA => [
                'Pesanan Kedaluwarsa',
                "Pesanan {$kode} ({$paket}) dengan jadwal {$tanggal} dibatalkan otomatis karena belum ".
                'diverifikasi admin dalam 3 hari. Kursi sudah dilepas. Silakan pesan ulang atau hubungi admin.',
                "Pesanan {$kode} Kedaluwarsa",
                route('booking.history'),
            ],
            self::KIND_KEDALUWARSA_ADMIN => [
                'Booking Kedaluwarsa Otomatis',
                "Pesanan {$kode} ({$paket}) jadwal {$tanggal} dibatalkan otomatis karena tidak diverifikasi ".
                'dalam 3 hari. Kursi sudah dilepas kembali ke kuota.',
                "Booking Kedaluwarsa Otomatis — {$kode}",
                route('admin.bookings.detail', $booking),
            ],
            default => [
                'Notifikasi Bramjono',
                'Ada pembaruan pada pesanan kamu.',
                'Notifikasi Bramjono Transwisata',
                route('booking.history'),
            ],
        };
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /** Isi tabel notifications, juga jadi penanda anti-dobel. */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'booking_id' => $this->booking->id,
            'kode' => $this->booking->kode(),
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->subject)
            ->greeting('Halo, '.$notifiable->name.'!')
            ->line($this->message);

        if (in_array($this->kind, [self::KIND_H3, self::KIND_H2], true)) {
            $mail->action('Lunasi Sekarang', $this->url)
                ->line('Setelah lewat batas, pesanan otomatis dibatalkan dan DP dianggap hangus.');
        }

        return $mail->line('Terima kasih, Bramjono Transwisata.');
    }
}
