<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // KEAMANAN: akun demo (password 'password') HANYA untuk lingkungan lokal.
        // Di produksi seeder ini berhenti — kalau `php artisan db:seed --force`
        // ikut jalan di server klien, akun superadmin lemah tidak akan tercipta.
        if (! app()->environment('local')) {
            $this->command?->warn('DatabaseSeeder dilewati: akun demo hanya untuk lingkungan lokal.');

            return;
        }

        // forceCreate: 'role' sengaja TIDAK ada di $fillable User (hak istimewa
        // role tidak boleh bisa lewat mass assignment) — seeder adalah satu-satunya
        // tempat selain superadmin yang boleh menentukan role.
        $this->firstOrCreateDemo(
            email: 'superadmin@bramjono.test',
            name: 'Super Admin',
            phone: '081200000001',
            role: 'superadmin',
        );

        $this->firstOrCreateDemo(
            email: 'admin@bramjono.test',
            name: 'Admin',
            phone: '081234567890',
            role: 'administrator',
        );

        $this->firstOrCreateDemo(
            email: 'customer@bramjono.test',
            name: 'Customer',
            phone: '081298765432',
            role: 'customer',
        );
    }

    private function firstOrCreateDemo(string $email, string $name, string $phone, string $role): void
    {
        if (User::where('email', $email)->exists()) {
            return;
        }

        User::forceCreate([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => 'password', // di-hash otomatis cast `password => hashed`
            'role' => $role,
        ]);
    }
}
