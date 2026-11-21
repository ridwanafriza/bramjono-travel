<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;

// TestCase Laravel langsung agar uji SQL tidak membutuhkan tabel database.
class PackageCreationTest extends TestCase
{
    public static function creators(): array
    {
        return [
            'administrator without photo' => ['administrator', false],
            'superadmin without photo' => ['superadmin', false],
            'administrator with photo' => ['administrator', true],
            'superadmin with photo' => ['superadmin', true],
        ];
    }

    #[DataProvider('creators')]
    public function test_package_insert_does_not_require_a_user_column(string $role, bool $withPhoto): void
    {
        config(['database.default' => 'mysql']);
        Storage::fake('public');
        $pdo = Mockery::mock(PDO::class);
        $pdo->shouldReceive('quote')->andReturnUsing(fn (string $value) => "'".str_replace("'", "''", $value)."'");
        DB::connection()->setPdo($pdo)->setReadPdo($pdo);

        $user = (new User)->forceFill(['id' => 1, 'name' => 'Admin Uji', 'role' => $role]);
        $data = [
            'nama_paket' => 'Ngawi Musikal Trip',
            'kategori' => 'paket_travel',
            'deskripsi' => 'Trip Eksklusif Ngawi Musikal',
            'harga_per_orang' => 250000,
            'is_active' => '1',
        ];

        if ($withPhoto) {
            $data['foto_destinasi'] = UploadedFile::fake()->createWithContent('destinasi.webp', base64_decode(
                'UklGRjoAAABXRUJQVlA4IC4AAAAQAgCdASoKAAoAAUAmJaACdLoB+AH4AAPIAP7udn/+oLQ18vxov/U4MHPn4/wA'
            ));
        }

        // Susun query MySQL asli tanpa menjalankannya pada database produksi.
        $queries = DB::connection()->pretend(function () use ($user, $data) {
            $this->actingAs($user)->post(route('admin.packages.store'), $data)
                ->assertRedirect(route('admin.packages.index'))
                ->assertSessionHasNoErrors()
                ->assertSessionHas('success');
        });

        $this->assertCount(1, $queries);
        $this->assertStringStartsWith('insert into `ms_travel_packages` ', $queries[0]['query']);
        $this->assertStringNotContainsString('`ms_users_id`', $queries[0]['query']);
        $this->assertContains('Ngawi Musikal Trip', $queries[0]['bindings']);
    }
}
