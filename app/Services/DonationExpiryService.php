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
    /**
     * Memproses donasi berstatus 'tersedia' atau 'diklaim' yang sudah melewati safe_until
     * menggunakan chunkById agar hemat memori.
     */
    public function prosesKedaluwarsa(): int
    {
        $sekarang = Carbon::now();
        $jumlahDiproses = 0;

        FoodDonation::query()
            ->whereIn('status', ['tersedia', 'diklaim'])
            ->where('safe_until', '<', $sekarang)
            ->chunkById(100, function (Collection $donations) use ($sekarang, &$jumlahDiproses): void {
                foreach ($donations as $donation) {
                    $berhasil = $this->tandaiSatuKedaluwarsa($donation->id, $sekarang);
                    if ($berhasil) {
                        $jumlahDiproses++;
                    }
                }
            });

        return $jumlahDiproses;
    }

    /**
     * Mengubah satu donasi melewati batas aman menjadi kedaluwarsa secara atomik.
     */
    private function tandaiSatuKedaluwarsa(int $donationId, Carbon $sekarang): bool
    {
        return DB::transaction(function () use ($donationId, $sekarang): bool {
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

            if (! $sekarang->greaterThan($lockedDonation->safe_until)) {
                return false;
            }

            $statusSebelumnya = $lockedDonation->status;
            $klaimDibatalkan = 0;

            // Jika donasi sudah diklaim namun melewati safe_until sebelum diambil, batalkan klaim menunggu
            if ($statusSebelumnya === 'diklaim') {
                $klaimDibatalkan = Claim::query()
                    ->where('food_donation_id', $lockedDonation->id)
                    ->where('status', 'menunggu')
                    ->update(['status' => 'dibatalkan']);
            }

            $lockedDonation->update([
                'status' => 'kedaluwarsa',
            ]);

            $deskripsi = $klaimDibatalkan > 0
                ? "Sistem menandai donasi {$lockedDonation->menu_name} kedaluwarsa dan membatalkan {$klaimDibatalkan} klaim yang belum diambil karena melewati batas waktu aman."
                : "Sistem menandai donasi {$lockedDonation->menu_name} kedaluwarsa karena melewati batas waktu aman.";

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
