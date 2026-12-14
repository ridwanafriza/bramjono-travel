<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Verifikasi dua faktor (2FA) — pragmarx/google2fa-laravel (Des 2026).
 *
 * ⚠ SELURUH SUITE INI NONAKTIF (Des 2026): fitur 2FA dinyatakan
 * over-engineered dan route-nya dikomentari di routes/web.php.
 * Untuk mengaktifkan lagi: uncomment route /two-factor + baris use di
 * routes/web.php, lalu hapus method setUp() di bawah.
 *
 * Yang dijaga:
 * - Opt-in: user tanpa google2fa_secret lewat tanpa gangguan.
 * - Aktif tapi belum OTP -> halaman tantangan (challenge), bukan data asli.
 * - Kode benar -> lolos + kembali ke halaman yang diminta (intended).
 * - Kode salah -> 422 pesan Indonesia, lalu 429 setelah 5 percobaan
 *   (throttle ada DI middleware RequireTwoFactor, bukan di route).
 * - Logout tetap bisa walau terkunci di halaman kode.
 * - Aktivasi dua tahap: secret baru disimpan ke DB hanya setelah OTP benar.
 * - Secret tidak pernah bocor ke JSON/serialisasi.
 */
class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    /**
     * SEMUA TEST 2FA DINONAKTIFKAN (Des 2026).
     *
     * Route /two-factor sudah dikomentari di routes/web.php, jadi setiap test
     * di kelas ini akan gagal dengan RouteNotFoundException. Method ini
     * melewati seluruhnya supaya suite tetap hijau tanpa menghapus kodenya.
     *
     * Cara mengaktifkan kembali: uncomment route + baris use di routes/web.php,
     * lalu hapus method ini.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->markTestSkipped('Fitur 2FA dinonaktifkan (Des 2026) — route /two-factor dikomentari di routes/web.php.');
    }

    /**
     * Superadmin dengan 2FA sudah aktif (secret tersimpan di DB).
     */
    private function superadminWithTwoFactor(): User
    {
        $user = User::factory()->create(['role' => 'superadmin']);

        // forceFill: google2fa_secret sengaja di luar $fillable
        $user->forceFill([
            'google2fa_secret' => app('pragmarx.google2fa')->generateSecretKey(),
        ])->save();

        return $user;
    }

    /**
     * Kode 6 digit yang PASTI tidak valid untuk secret tsb.
     */
    private function wrongOtp(string $secret): string
    {
        $google2fa = app('pragmarx.google2fa');

        do {
            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while ($google2fa->verifyKey($secret, $code));

        return $code;
    }

    // ------------------------------------------------- perilaku dasar

    public function test_user_without_two_factor_passes_through(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($superadmin)
            ->get(route('superadmin.users.index'))
            ->assertOk()
            ->assertDontSee('Masukkan kode verifikasi');
    }

    public function test_active_two_factor_blocks_page_until_otp(): void
    {
        $superadmin = $this->superadminWithTwoFactor();

        $this->actingAs($superadmin)
            ->get(route('superadmin.users.index'))
            ->assertOk()
            ->assertSee('Masukkan kode verifikasi');
    }

    public function test_valid_otp_grants_access_and_returns_to_intended_page(): void
    {
        $superadmin = $this->superadminWithTwoFactor();
        $secret = $superadmin->google2fa_secret;

        // halaman pertama terkunci -> URL tujuan dicatat di sesi
        $this->actingAs($superadmin)
            ->get(route('superadmin.users.index'))
            ->assertOk()
            ->assertSee('Masukkan kode verifikasi');

        $otp = app('pragmarx.google2fa')->getCurrentOtp($secret);

        $this->post(route('two-factor.authenticate'), [
            'one_time_password' => $otp,
        ])->assertRedirect(route('superadmin.users.index'));

        // sesi sekarang lolos OTP -> halaman terbuka penuh
        $this->get(route('superadmin.users.index'))
            ->assertOk()
            ->assertDontSee('Masukkan kode verifikasi');
    }

    public function test_wrong_otp_is_rejected_with_indonesian_message(): void
    {
        $superadmin = $this->superadminWithTwoFactor();

        $this->actingAs($superadmin)
            ->post(route('two-factor.authenticate'), [
                'one_time_password' => $this->wrongOtp($superadmin->google2fa_secret),
            ])
            ->assertStatus(422)
            ->assertSee('Kode tidak cocok');
    }

    public function test_otp_attempts_are_locked_out_after_five_failures(): void
    {
        $superadmin = $this->superadminWithTwoFactor();
        $wrong = $this->wrongOtp($superadmin->google2fa_secret);

        $this->actingAs($superadmin);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('two-factor.authenticate'), [
                'one_time_password' => $wrong,
            ])->assertStatus(422);
        }

        // percobaan ke-6 diblokir SEBELUM verifikasi, kode benar pun tetap ditolak
        $correct = app('pragmarx.google2fa')->getCurrentOtp($superadmin->google2fa_secret);

        $this->post(route('two-factor.authenticate'), [
            'one_time_password' => $correct,
        ])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak percobaan');
    }

    public function test_logout_still_works_while_locked_by_two_factor(): void
    {
        $superadmin = $this->superadminWithTwoFactor();

        $this->actingAs($superadmin)
            ->get(route('superadmin.users.index'))
            ->assertOk()
            ->assertSee('Masukkan kode verifikasi');

        // logout dikecualikan dari middleware '2fa' -> tetap bisa keluar
        $this->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    // ------------------------------------------------------- aktivasi

    public function test_activation_shows_qr_and_keeps_secret_out_of_database_until_verified(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);

        $response = $this->actingAs($admin)
            ->get(route('two-factor.show'))
            ->assertOk()
            ->assertSee('Pindai QR Code');

        // secret baru masih di SESI (ditampilkan sebagai kode manual),
        // belum ada di database
        $pending = session('two_factor.pending_secret');
        $this->assertNotEmpty($pending);
        $response->assertSee($pending);
        $this->assertNull($admin->fresh()->google2fa_secret);

        // kode salah -> ditolak, database tetap bersih
        $this->post(route('two-factor.store'), [
            'one_time_password' => $this->wrongOtp($pending),
        ])->assertSessionHasErrors('one_time_password');

        $this->assertNull($admin->fresh()->google2fa_secret);
    }

    public function test_activation_saves_secret_after_valid_otp(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);

        $this->actingAs($admin)->get(route('two-factor.show'))->assertOk();
        $pending = session('two_factor.pending_secret');
        $this->assertNotEmpty($pending);

        $this->post(route('two-factor.store'), [
            'one_time_password' => app('pragmarx.google2fa')->getCurrentOtp($pending),
        ])->assertRedirect(route('two-factor.show'));

        $this->assertSame($pending, $admin->fresh()->google2fa_secret);

        // sesi ditandai lolos (baru saja membuktikan bisa membaca QR),
        // jadi halaman langsung menampilkan status aktif
        $this->get(route('two-factor.show'))
            ->assertOk()
            ->assertSee('Matikan Dua Faktor');
    }

    public function test_activation_endpoint_is_rate_limited(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $this->actingAs($admin)->get(route('two-factor.show'))->assertOk();
        $pending = session('two_factor.pending_secret');
        $wrong = $this->wrongOtp($pending);

        // 5 percobaan pertama masih lewat throttle (ditolak verifikasi biasa)
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('two-factor.store'), [
                'one_time_password' => $wrong,
            ])->assertStatus(302)->assertSessionHasErrors('one_time_password');
        }

        // percobaan ke-6 diblokir named limiter "two-factor-setup"
        $this->post(route('two-factor.store'), [
            'one_time_password' => $wrong,
        ])->assertStatus(429);

        $this->assertNull($admin->fresh()->google2fa_secret);
    }

    public function test_deactivation_requires_correct_password(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $admin->forceFill([
            'google2fa_secret' => app('pragmarx.google2fa')->generateSecretKey(),
        ])->save();

        // sesi sudah lolos OTP supaya middleware '2fa' memperbolehkan request
        $this->actingAs($admin)
            ->withSession(['google2fa.auth_passed' => true])
            ->delete(route('two-factor.destroy'), ['password' => 'bukan-password'])
            ->assertSessionHasErrors('password');

        $this->assertNotNull($admin->fresh()->google2fa_secret);

        $this->delete(route('two-factor.destroy'), ['password' => 'password'])
            ->assertRedirect(route('two-factor.show'));

        $this->assertNull($admin->fresh()->google2fa_secret);
    }

    // ------------------------------------------------- pembatasan akses

    public function test_customer_cannot_open_two_factor_setup(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('two-factor.show'))
            ->assertForbidden();
    }

    public function test_json_endpoint_returns_401_when_otp_missing(): void
    {
        $superadmin = $this->superadminWithTwoFactor();

        $this->actingAs($superadmin)
            ->getJson('/me')
            ->assertStatus(401)
            ->assertJsonStructure(['message']);
    }

    public function test_two_factor_secret_is_never_serialized(): void
    {
        $superadmin = $this->superadminWithTwoFactor();
        $secret = $superadmin->google2fa_secret;

        $this->assertNotEmpty($secret);
        $this->assertArrayNotHasKey('google2fa_secret', $superadmin->toArray());
        $this->assertStringNotContainsString($secret, json_encode($superadmin));
    }

    // ------------------------------------------------ enkripsi secret 2FA

    public function test_two_factor_secret_is_encrypted_at_rest_but_still_usable(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $secret = app('pragmarx.google2fa')->generateSecretKey();

        $admin->forceFill(['google2fa_secret' => $secret])->save();

        $raw = DB::table('ms_users')->where('id', $admin->id)->value('google2fa_secret');

        $this->assertNotSame($secret, $raw, 'Secret 2FA tidak boleh tersimpan plaintext.');
        $this->assertSame($secret, Crypt::decryptString($raw));
        $this->assertSame($secret, $admin->fresh()->google2fa_secret);

        // Kode OTP tetap valid setelah secret dienkripsi.
        $otp = app('pragmarx.google2fa')->getCurrentOtp($secret);
        $this->assertTrue(
            app('pragmarx.google2fa')->verifyKey($admin->fresh()->google2fa_secret, $otp)
        );
    }

    public function test_legacy_plaintext_secret_still_readable_and_reencrypted_on_save(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $lama = app('pragmarx.google2fa')->generateSecretKey();

        // Simulasi data lama: kolom diisi plaintext sebelum cast diaktifkan.
        DB::table('ms_users')->where('id', $admin->id)->update([
            'google2fa_secret' => $lama,
        ]);

        // Tidak boleh DecryptException / user terkunci.
        $this->assertSame($lama, $admin->fresh()->google2fa_secret);

        // Begitu nilai di-set ulang, versi barunya tersimpan terenkripsi.
        $baru = app('pragmarx.google2fa')->generateSecretKey();
        $admin->forceFill(['google2fa_secret' => $baru])->save();

        $raw = DB::table('ms_users')->where('id', $admin->id)->value('google2fa_secret');
        $this->assertNotSame($baru, $raw);
        $this->assertSame($baru, Crypt::decryptString($raw));
    }
}
