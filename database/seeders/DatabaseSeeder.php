<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Menjalankan seeder utama aplikasi.
     *
     * Akun demo dikelola di UserSeeder (semua akun berpassword: "password").
     */
    public function run(): void
    {
        // Akun demo berpassword "password": jangan pernah dibuat di server produksi
        if (app()->isProduction()) {
            $this->command?->error('Seeder demo diblokir di lingkungan production (akun demo berpassword lemah).');

            return;
        }

        $this->call([
            UserSeeder::class,
            FoodDonationSeeder::class,
        ]);
    }
}
