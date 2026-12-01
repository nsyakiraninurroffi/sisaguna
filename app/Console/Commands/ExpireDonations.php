<?php

namespace App\Console\Commands;

use App\Services\DonationExpiryService;
use Illuminate\Console\Command;

class ExpireDonations extends Command
{
    /**
     * Nama dan signature perintah Artisan.
     *
     * @var string
     */
    protected $signature = 'app:expire-donations';

    /**
     * Deskripsi perintah Artisan.
     *
     * @var string
     */
    protected $description = 'Menandai donasi yang melewati batas aman sebagai kedaluwarsa dan membatalkan klaim yang belum diambil.';

    /**
     * Menjalankan proses kedaluwarsa donasi melalui DonationExpiryService.
     */
    public function handle(DonationExpiryService $expiryService): int
    {
        $jumlahDiproses = $expiryService->prosesKedaluwarsa();

        $this->info("Jumlah donasi kedaluwarsa yang diproses: {$jumlahDiproses}");

        return self::SUCCESS;
    }
}
