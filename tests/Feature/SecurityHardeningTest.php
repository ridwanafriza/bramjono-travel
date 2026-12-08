<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * Regresi untuk hasil audit keamanan Des 2026:
 * - security headers (SecurityHeaders middleware)
 * - throttle login per-akun (AuthController::login)
 * - invalidasi sesi lain saat ganti password (AuthenticateSession)
 * - role tidak bisa lewat mass assignment ($fillable tanpa role)
 * - backup database (db:backup)
 */
class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------ headers

    public function test_security_headers_are_sent_on_public_pages(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'");
    }

    public function test_hsts_is_only_sent_over_https(): void
    {
        // http (localhost) -> HSTS tidak dikirim (browser mengabaikannya juga)
        $this->get('/')->assertOk()
            ->assertHeaderMissing('Strict-Transport-Security');

        // https (nanti di produksi) -> HSTS aktif
        $this->get('https://localhost/')->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    // -------------------------------------------------- throttle per-akun

    public function test_login_is_rate_limited_per_account(): void
    {
        $customer = User::factory()->create();
        $wrong = ['login' => $customer->email, 'password' => 'password-salah'];

        // 5 kegagalan pertama masih dijawab "password salah" (422)
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', $wrong)->assertStatus(422);
        }

        // percobaan ke-6 diblokir jeda10 menit (429) — ini lapis yang tidak
        // dimiliki throttle per-IP route (bisa diakali banyak IP)
        $this->postJson('/login', $wrong)
            ->assertStatus(429)
            ->assertJsonStructure(['message']);
    }

    public function test_successful_login_resets_account_throttle(): void
    {
        $customer = User::factory()->create();
        $wrong = ['login' => $customer->email, 'password' => 'password-salah'];

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/login', $wrong)->assertStatus(422);
        }

        // login sukses -> counter kegagalan akun ini dihapus
        $this->postJson('/login', [
            'login' => $customer->email,
            'password' => 'password',
        ])->assertOk();

        Auth::logout();

        // gagal lagi setelah sukses -> kembali422 biasa, bukan429
        $this->postJson('/login', $wrong)->assertStatus(422);
    }

    // ------------------------------------------- invalidasi sesi ganti password

    public function test_password_change_logs_out_other_sessions(): void
    {
        $customer = User::factory()->create();

        // "perangkat lain": sesi yang menyimpan hash password saat login
        $this->actingAs($customer)
            ->withSession(['password_hash_web' => $customer->getAuthPassword()]);

        // password diganti dari jalur lain (mis. superadmin lewat menu Pengguna)
        $customer->update(['password' => 'password-baru-999']);

        // request berikutnya dari perangkat itu -> hash di sesi tidak cocok -> logout
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_password_change_keeps_current_session_logged_in(): void
    {
        $customer = User::factory()->create(['password' => 'password-lama-123']);
        $profileUrl = route('profile');

        $this->actingAs($customer)
            ->withSession(['password_hash_web' => $customer->getAuthPassword()]);

        $this->put(route('profile.password'), [
            'current_password' => 'password-lama-123',
            'password' => 'password-baru-456',
            'password_confirmation' => 'password-baru-456',
        ])->assertRedirect($profileUrl)->assertSessionHasNoErrors();

        // perangkat yang mengganti password TIDAK boleh ikut lempar keluar
        $this->get('/dashboard')->assertOk();
    }

    // ------------------------------------------------------- role & backup

    public function test_role_is_not_mass_assignable(): void
    {
        $user = new User;
        $user->fill([
            'name' => 'Penyusup',
            'email' => 'penyusup@example.test',
            'phone' => '081200009999',
            'password' => 'rahasia123',
            'role' => 'superadmin', // harus DIABAIKAN model
        ]);

        $this->assertNull($user->role, 'role tidak boleh masuk lewat fill()/mass assignment.');
    }

    public function test_backup_command_rejects_non_mysql_driver(): void
    {
        // lingkungan test memakai sqlite -> perintah harus menolak dengan jelas
        // (jalur mysqldump sendiri diverifikasi manual di lingkungan MySQL)
        $this->artisan('db:backup')->assertFailed();
    }

    // ------------------------------------------- cookie Secure & timing login

    public function test_session_cookie_flag_follows_app_url_scheme(): void
    {
        // APP_URL lokal http -> secure=false (kalau true, login lokal rusak:
        // browser tidak mengirim cookie Secure lewat http)
        $this->assertFalse(config('session.secure'));

        // APP_URL https (produksi) -> SESSION_SECURE_COOKIE tidak di-set,
        // tapi cookie tetap ditandai Secure otomatis (lihat config/session.php)
        $original = env('APP_URL');

        try {
            Env::getRepository()->set('APP_URL', 'https://bramjono.test');

            $session = require base_path('config/session.php');

            $this->assertTrue($session['secure']);
        } finally {
            Env::getRepository()->set('APP_URL', $original);
        }
    }

    public function test_login_with_unknown_account_still_returns_generic_error(): void
    {
        // akun tidak ada -> jalur Hash::check hash dummy (penyama waktu respons)
        // tetap berjalan dan pesannya identik dengan "password salah"
        $this->postJson('/login', [
            'login' => 'tidak-ada@example.test',
            'password' => 'apapun123',
        ])->assertStatus(422)
            ->assertJsonStructure(['message']);
    }
}
