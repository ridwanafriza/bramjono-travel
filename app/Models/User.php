<?php

namespace App\Models;

use App\Casts\EncryptedOrPlaintext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Daftar role yang didukung, beserta label tampilannya.
     *
     * Pusat definisi role — validasi form kelola pengguna, select di view,
     * dan roleLabel() semuanya baca dari sini. Kalau nanti mau nambah role
     * baru (mis. 'crew' / 'staf'), cukup tambah satu baris di array ini +
     * tambah enum kolom `role` di phpMyAdmin (DB manual, jangan migrate).
     */
    public const array ROLE_LABELS = [
        'customer' => 'Customer',
        'administrator' => 'Administrator',
        'superadmin' => 'Superadmin',
    ];

    protected $table = 'ms_users';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        // 'role' TIDAK boleh di sini: role = hak istimewa. Kalau ada, satu
        // `User::create($request->all())` di kode masa depan = eskalasi
        // superadmin dadakan. Penentuan role hanya lewat forceCreate di
        // seeder dan UserManagementController (superadmin).
    ];

    protected $hidden = [
        'password',
        'remember_token',
        // rahasia 2FA: tidak boleh ikut terkirim di JSON / view apa pun
        'google2fa_secret',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            // KEAMANAN: secret 2FA = kunci utama TOTP. Nilai di database
            // dienkripsi dengan APP_KEY, jadi kalau dump DB bocor penyerang
            // tidak bisa langsung membuat kode OTP. Cast ini juga membaca
            // secret lama yang masih plaintext supaya user tidak terkunci.
            'google2fa_secret' => EncryptedOrPlaintext::class,
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'user_id');
    }

    /**
     * Inisial nama user (2 huruf pertama) buat avatar.
     * Contoh: "Ridwan Afriza" -> "RA"
     */
    public function initials(): string
    {
        return collect(explode(' ', trim((string) $this->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->join('');
    }

    /**
     * Label role buat ditampilkan ke user.
     * Kolom role: customer | administrator | superadmin (ada juga legacy 'admin').
     */
    public function roleLabel(): string
    {
        return match ($this->role) {
            'administrator', 'admin' => self::ROLE_LABELS['administrator'],
            default => self::ROLE_LABELS[$this->role] ?? 'Customer',
        };
    }

    /**
     * Opsi role (value => label) buat select form kelola pengguna.
     * Ditambah di sini kalau role baru (crew/staf) sudah masuk DB.
     */
    public static function roleOptions(): array
    {
        return self::ROLE_LABELS;
    }

    /**
     * Semua value role yang boleh dipilih di form.
     */
    public static function roleValues(): array
    {
        return array_keys(self::ROLE_LABELS);
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['administrator', 'admin'], true);
    }

    /**
     * Akun yang boleh diubah lewat panel kelola pengguna: admin & superadmin.
     * Superadmin ikut supaya akun superadmin bisa pulih kalau lupa password.
     */
    public function isManageable(): bool
    {
        return $this->isAdmin() || $this->isSuperadmin();
    }

    /**
     * Apakah user ini sudah mengaktifkan verifikasi dua faktor?
     *
     * NULL = belum aktif -> middleware RequireTwoFactor membiarkannya lewat,
     * jadi 2FA di aplikasi ini bersifat aktif-sendiri (opt-in), bukan memaksa.
     */
    public function hasTwoFactorEnabled(): bool
    {
        return filled($this->google2fa_secret);
    }
}
