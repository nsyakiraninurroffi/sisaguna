<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Claim;
use App\Models\FoodDonation;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DonationExpiryService
{
    public function __construct(
        private readonly FoodSafetyService $foodSafetyService
    ) {}

    /**
     * Memproses donasi berstatus 'tersedia' atau 'diklaim' yang sudah melewati batas waktu
     * pengambilan sesuai jalurnya (distribusi => safe_until; daur_ulang => created_at + jendela)
     * menggunakan chunkById agar hemat memori.
     */
    public function prosesKedaluwarsa(): int
    {
        $sekarang = Carbon::now();
        $batasDaurUlang = $sekarang->copy()->subHours((int) config('foodsafety.jendela_daur_ulang_jam', 24));
        $jumlahDiproses = 0;

        FoodDonation::query()
            ->whereIn('status', ['tersedia', 'diklaim'])
            ->where(function ($query) use ($sekarang, $batasDaurUlang): void {
                $query->where(function ($sub) use ($sekarang): void {
                    $sub->where('route', 'distribusi')
                        ->where('safe_until', '<', $sekarang);
                })->orWhere(function ($sub) use ($batasDaurUlang): void {
                    $sub->where('route', 'daur_ulang')
                        ->where('created_at', '<', $batasDaurUlang);
                });
            })
            ->chunkById(100, function (Collection $donations) use (&$jumlahDiproses): void {
                foreach ($donations as $donation) {
                    if ($this->tandaiSatuKedaluwarsa($donation->id)) {
                        $jumlahDiproses++;
                    }
                }
            });

        return $jumlahDiproses;
    }

    /**
     * Mengubah satu donasi yang melewati batas pengambilan menjadi kedaluwarsa secara atomik.
     */
    private function tandaiSatuKedaluwarsa(int $donationId): bool
    {
        return DB::transaction(function () use ($donationId): bool {
            /** @var FoodDonation|null $lockedDonation */
            $lockedDonation = FoodDonation::query()
                ->whereKey($donationId)
                ->lockForUpdate()
                ->first();

            if ($lockedDonation === null) {
                return false;
            }

            if (! in_array($lockedDonation->status, ['tersedia', 'diklaim'], true)) {
                return false;
            }

            if (! $this->foodSafetyService->sudahLewatBatasAmbil($lockedDonation)) {
                return false;
            }

            $statusSebelumnya = $lockedDonation->status;
            $klaimDibatalkan = 0;

            // Jika donasi sudah diklaim namun melewati batas ambil sebelum diambil, batalkan klaim menunggu
            if ($statusSebelumnya === 'diklaim') {
                $klaimDibatalkan = Claim::query()
                    ->where('food_donation_id', $lockedDonation->id)
                    ->where('status', 'menunggu')
                    ->update(['status' => 'dibatalkan']);
            }

            $lockedDonation->update([
                'status' => 'kedaluwarsa',
            ]);

            $keteranganBatas = $lockedDonation->route === 'daur_ulang'
                ? 'batas waktu pengambilan daur ulang'
                : 'batas waktu aman';

            $deskripsi = $klaimDibatalkan > 0
                ? "Sistem menandai donasi {$lockedDonation->menu_name} kedaluwarsa dan membatalkan {$klaimDibatalkan} klaim yang belum diambil karena melewati {$keteranganBatas}."
                : "Sistem menandai donasi {$lockedDonation->menu_name} kedaluwarsa karena melewati {$keteranganBatas}.";

            // user_id diisi null karena aksi dijalankan otomatis oleh sistem
            ActivityLog::create([
                'user_id' => null,
                'food_donation_id' => $lockedDonation->id,
                'action' => 'donasi_kedaluwarsa',
                'description' => $deskripsi,
            ]);

            return true;
        });
    }
}
