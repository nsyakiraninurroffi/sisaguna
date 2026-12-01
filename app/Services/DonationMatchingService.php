<?php

namespace App\Services;

use App\Models\FoodDonation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class DonationMatchingService
{
    public function __construct(
        private readonly HaversineService $haversineService
    ) {}

    /**
     * Mengambil seluruh donasi tersedia yang cocok dengan mitra_type dan belum kedaluwarsa,
     * lalu mengurutkannya dari jarak terdekat ke koordinat mitra.
     *
     * @return Collection<int, FoodDonation>
     */
    public function donasiTersediaUntukMitra(User $mitra): Collection
    {
        if (! $mitra->mitra_type) {
            return collect();
        }

        $donations = FoodDonation::query()
            ->with('pic')
            ->where('status', 'tersedia')
            ->where('safe_until', '>=', Carbon::now())
            ->where('route', $mitra->mitra_type)
            ->get();

        // Hitung jarak Haversine dari koordinat PIC sekolah pemilik donasi ke koordinat mitra
        return $donations
            ->map(function (FoodDonation $donation) use ($mitra): FoodDonation {
                $jarak = $this->hitungJarakDariPicKeMitra($donation, $mitra);
                $donation->setAttribute('distance_km', $jarak);

                return $donation;
            })
            ->sortBy(fn (FoodDonation $donation): float => $donation->getAttribute('distance_km') ?? INF)
            ->values();
    }

    /**
     * Mengambil daftar donasi tersedia terurut terdekat dengan paginasi.
     *
     * @return LengthAwarePaginator<int, FoodDonation>
     */
    public function daftarUntukMitra(User $mitra, int $perPage = 10): LengthAwarePaginator
    {
        $sorted = $this->donasiTersediaUntukMitra($mitra);
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $pageItems = $sorted->forPage($currentPage, $perPage)->values();

        return new LengthAwarePaginator(
            $pageItems,
            $sorted->count(),
            $perPage,
            $currentPage,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'page',
            ]
        );
    }

    /**
     * Menghitung jarak km antara koordinat PIC dan mitra jika kedua koordinat tersedia.
     */
    private function hitungJarakDariPicKeMitra(FoodDonation $donation, User $mitra): ?float
    {
        $pic = $donation->pic;

        if ($pic === null
            || $pic->latitude === null
            || $pic->longitude === null
            || $mitra->latitude === null
            || $mitra->longitude === null) {
            return null;
        }

        return $this->haversineService->hitungJarakKm(
            (float) $pic->latitude,
            (float) $pic->longitude,
            (float) $mitra->latitude,
            (float) $mitra->longitude
        );
    }
}
