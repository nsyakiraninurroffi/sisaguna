<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\DonationService;
use Illuminate\Console\Command;

class DemoDonasiBaru extends Command
{
    protected $signature = 'app:demo-donasi-baru';

    protected $description = 'Membuat satu donasi baru atas nama PIC demo untuk memperlihatkan pembaruan langsung di layar mitra.';

    public function handle(DonationService $donationService): int
    {
        $pic = User::query()->where('email', 'pic@foodrescue.test')->first();

        if (! $pic) {
            $this->error('Akun PIC demo belum ada. Jalankan dulu: php artisan migrate --seed');

            return self::FAILURE;
        }

        $menu = collect([
            ['Nasi Ayam Kecap dan Capcay', 32],
            ['Nasi Ikan Patin Bakar dan Lalapan', 28],
            ['Nasi Tahu Tempe Bacem dan Sayur Asem', 45],
            ['Nasi Soto Ayam dan Perkedel', 38],
        ])->random();

        $donasi = $donationService->buat($pic, [
            'menu_name' => $menu[0],
            'portions' => $menu[1],
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => now()->subMinutes(random_int(20, 60)),
            'notes' => 'Dibuat oleh perintah demo untuk menguji pembaruan langsung.',
            'declaration_confirmed' => true,
        ]);

        $this->info("Donasi baru dibuat: {$donasi->menu_name} ({$donasi->portions} porsi, jalur {$donasi->route}).");

        return self::SUCCESS;
    }
}
