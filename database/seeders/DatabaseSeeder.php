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
        User::firstOrCreate(
            ['email' => 'superadmin@bramjono.test'],
            [
                'name' => 'Super Admin',
                'phone' => '081200000001',
                'password' => 'password',
                'role' => 'superadmin',
            ]
        );

        User::firstOrCreate(
            ['email' => 'admin@bramjono.test'],
            [
                'name' => 'Admin',
                'phone' => '081234567890',
                'password' => 'password',
                'role' => 'administrator',
            ]
        );

        User::firstOrCreate(
            ['email' => 'customer@bramjono.test'],
            [
                'name' => 'Customer',
                'phone' => '081298765432',
                'password' => 'password',
                'role' => 'customer',
            ]
        );
    }
}
