<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Mengisi data akun demo awal (1 admin, 1 PIC, 3 mitra terverifikasi, 1 mitra belum terverifikasi di sekitar Cianjur).
     *
     * Daftar akun demo (semua akun berpassword: "password"):
     * - Admin                : admin@foodrescue.test       (role: admin)
     * - PIC Sekolah          : pic@foodrescue.test         (role: pic)
     * - Mitra Distribusi 1   : distribusi1@foodrescue.test (role: mitra, mitra_type: distribusi, is_verified: true)
     * - Mitra Distribusi 2   : distribusi2@foodrescue.test (role: mitra, mitra_type: distribusi, is_verified: true)
     * - Mitra Daur Ulang 1   : daurulang@foodrescue.test   (role: mitra, mitra_type: daur_ulang, is_verified: true)
     * - Mitra Belum Verif    : mitra.baru@foodrescue.test  (role: mitra, mitra_type: distribusi, is_verified: false)
     */
    public function run(): void
    {
        // Semua akun demo memakai password "password" sesuai definisi UserFactory.
        $accounts = [
            [
                'factory' => fn () => User::factory()->admin(),
                'attributes' => [
                    'name' => 'Admin Food Rescue MBG',
                    'email' => 'admin@foodrescue.test',
                    'organization_name' => 'Tim Pengelola Food Rescue MBG Cianjur',
                    'phone' => '081200000001',
                    'address' => 'Jl. Siti Jenab No. 31, Pamoyanan, Kec. Cianjur, Kab. Cianjur',
                    'latitude' => -6.8225910,
                    'longitude' => 107.1425320,
                ],
            ],
            [
                'factory' => fn () => User::factory()->pic(),
                'attributes' => [
                    'name' => 'Budi Santoso',
                    'email' => 'pic@foodrescue.test',
                    'organization_name' => 'SDN Ibu Jenab 1 Cianjur',
                    'phone' => '081200000002',
                    'address' => 'Jl. Siliwangi No. 45, Sawah Gede, Kec. Cianjur, Kab. Cianjur',
                    'latitude' => -6.8195200,
                    'longitude' => 107.1408500,
                ],
            ],
            [
                'factory' => fn () => User::factory()->mitra('distribusi')->verified(),
                'attributes' => [
                    'name' => 'Siti Rahmawati',
                    'email' => 'distribusi1@foodrescue.test',
                    'organization_name' => 'Yayasan Peduli Pangan Cianjur',
                    'phone' => '081200000003',
                    'address' => 'Jl. Prof. Moch. Yamin No. 18, Solokpandan, Kec. Cianjur, Kab. Cianjur',
                    'latitude' => -6.8264100,
                    'longitude' => 107.1389200,
                ],
            ],
            [
                'factory' => fn () => User::factory()->mitra('distribusi')->verified(),
                'attributes' => [
                    'name' => 'Ahmad Fauzi',
                    'email' => 'distribusi2@foodrescue.test',
                    'organization_name' => 'Komunitas Berbagi Cianjur',
                    'phone' => '081200000004',
                    'address' => 'Jl. Raya Bandung Km. 3, Bojong, Kec. Karangtengah, Kab. Cianjur',
                    'latitude' => -6.8098500,
                    'longitude' => 107.1632400,
                ],
            ],
            [
                'factory' => fn () => User::factory()->mitra('daur_ulang')->verified(),
                'attributes' => [
                    'name' => 'Dedi Kurniawan',
                    'email' => 'daurulang@foodrescue.test',
                    'organization_name' => 'Bank Kompos & Maggot Cianjur',
                    'phone' => '081200000005',
                    'address' => 'Jl. Dr. Muwardi No. 102, Muka, Kec. Cianjur, Kab. Cianjur',
                    'latitude' => -6.8142700,
                    'longitude' => 107.1510800,
                ],
            ],
            [
                'factory' => fn () => User::factory()->mitra('distribusi')->unverifiedMitra(),
                'attributes' => [
                    'name' => 'Rina Marlina',
                    'email' => 'mitra.baru@foodrescue.test',
                    'organization_name' => 'Posyandu Melati Cianjur',
                    'phone' => '081200000006',
                    'address' => 'Jl. KH Abdullah bin Nuh No. 14, Sawah Gede, Kec. Cianjur, Kab. Cianjur',
                    'latitude' => -6.8178500,
                    'longitude' => 107.1362100,
                ],
            ],
        ];

        foreach ($accounts as $account) {
            // Lewati jika email sudah ada agar seeder aman dijalankan berulang.
            if (User::query()->where('email', $account['attributes']['email'])->exists()) {
                continue;
            }

            $account['factory']()->create($account['attributes']);
        }
    }
}
