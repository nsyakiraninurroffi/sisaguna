<?php

namespace App\Console\Commands;

use Database\Seeders\FoodDonationSeeder;
use Illuminate\Console\Command;

class DemoSegarkan extends Command
{
    protected $signature = 'app:demo-segarkan {--force : Lewati konfirmasi}';

    protected $description = 'Menyegarkan donasi aktif demo agar waktunya dihitung dari sekarang (data historis tetap).';

    public function handle(): int
    {
        if (app()->environment('production') && ! $this->option('force')) {
            $this->error('Perintah ini tidak dijalankan di production tanpa opsi --force.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm('Donasi aktif (bukan historis) beserta klaimnya akan diganti. Lanjutkan?', true)) {
            $this->warn('Dibatalkan.');

            return self::SUCCESS;
        }

        $jumlah = (new FoodDonationSeeder)->segarkanDonasiAktif();

        if ($jumlah === 0) {
            $this->error('Akun demo belum ada. Jalankan dulu: php artisan migrate --seed');

            return self::FAILURE;
        }

        $this->info("Selesai. {$jumlah} donasi aktif demo dibuat ulang dari waktu sekarang.");

        return self::SUCCESS;
    }
}
