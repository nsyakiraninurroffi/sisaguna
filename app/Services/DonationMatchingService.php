<?php

namespace App\Services;

use App\Models\FoodDonation;
use App\Models\User;
use App\Support\Angka;
use App\Support\Telepon;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class DonationMatchingService
{
    public function __construct(
        private readonly HaversineService $haversineService,
        private readonly FoodSafetyService $foodSafetyService
    ) {}

    /**
     * Mengambil seluruh donasi tersedia yang cocok dengan mitra_type dan belum melewati batas waktu ambil,
     * lalu mengurutkannya dari jarak terdekat ke koordinat mitra beserta estimasi waktu tempuhnya.
     *
     * @return Collection<int, FoodDonation>
     */
    public function donasiTersediaUntukMitra(User $mitra): Collection
    {
        if (! $mitra->mitra_type) {
            return collect();
        }

        $donations = $this->queryDonasiAktifUntukJalur($mitra->mitra_type)
            ->get()
            ->filter(fn (FoodDonation $donation): bool => ! $this->foodSafetyService->sudahLewatBatasAmbil($donation));

        // Hitung jarak Haversine dan estimasi waktu tempuh dari koordinat PIC sekolah ke mitra
        return $donations
            ->map(function (FoodDonation $donation) use ($mitra): FoodDonation {
                $jarak = $this->hitungJarakDariPicKeMitra($donation, $mitra);
                $jarakPerhitungan = $jarak !== null ? round($jarak, 2) : null;

                $donation->setAttribute('distance_km', $jarak);
                $donation->setAttribute(
                    'estimated_travel_minutes',
                    $jarakPerhitungan !== null
                        ? $this->foodSafetyService->estimasiTempuhMenit($jarakPerhitungan)
                        : null
                );
                $donation->setAttribute(
                    'is_reachable',
                    $this->foodSafetyService->bisaDijangkau($donation, $jarakPerhitungan)
                );

                return $donation;
            })
            ->sortBy(fn (FoodDonation $donation): float => $donation->getAttribute('distance_km') ?? INF)
            ->values();
    }

    /**
     * Menghitung jumlah donasi tersedia yang cocok untuk mitra terverifikasi (untuk badge navigasi).
     */
    public function jumlahTersediaUntukMitra(User $mitra): int
    {
        if ($mitra->role !== 'mitra' || ! $mitra->is_verified || ! $mitra->mitra_type) {
            return 0;
        }

        return $this->queryDonasiAktifUntukJalur($mitra->mitra_type, false)->count();
    }

    /**
     * Mengambil maksimal 3 mitra terverifikasi terdekat yang sesuai jalur donasi,
     * masih sempat menjangkau batas waktu, dan memiliki nomor WhatsApp valid.
     *
     * @return Collection<int, array{
     *     mitra: User,
     *     distance_km: ?float,
     *     estimated_travel_minutes: ?int,
     *     whatsapp_number: string,
     *     whatsapp_url: string
     * }>
     */
    public function mitraTerdekatUntukDonasi(FoodDonation $donation, int $limit = 3): Collection
    {
        if ($donation->status !== 'tersedia' || $this->foodSafetyService->sudahLewatBatasAmbil($donation)) {
            return collect();
        }

        $donation->loadMissing('pic');

        $batasAmbil = $this->foodSafetyService
            ->batasWaktuAmbil($donation)
            ->copy()
            ->setTimezone(config('app.timezone'));

        $labelJalur = $donation->route === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi';
        $porsiFormat = Angka::format($donation->portions);
        $namaSekolah = $donation->pic?->organization_name ?: $donation->pic?->name ?: 'Sekolah PIC MBG';
        $tautanDonasi = route('mitra.donations.index');

        $pesanWhatsapp = implode("\n", [
            "Halo, ada surplus ompreng MBG ({$labelJalur}) dari {$namaSekolah}:",
            "Menu: {$donation->menu_name}",
            "Jumlah: {$porsiFormat} porsi",
            "Batas ambil: {$batasAmbil->format('d/m/Y H:i')} WIB",
            "Lihat & klaim di SisaGuna: {$tautanDonasi}",
        ]);

        return User::query()
            ->where('role', 'mitra')
            ->where('is_verified', true)
            ->where('mitra_type', $donation->route)
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->get()
            ->map(function (User $mitra) use ($donation, $pesanWhatsapp): ?array {
                $whatsappUrl = Telepon::buatUrlWhatsapp($mitra->phone, $pesanWhatsapp);
                $whatsappNumber = Telepon::keFormatWhatsapp($mitra->phone);

                if ($whatsappUrl === null || $whatsappNumber === null) {
                    return null;
                }

                $jarak = $this->hitungJarakDariPicKeMitra($donation, $mitra);
                $jarakPerhitungan = $jarak !== null ? round($jarak, 2) : null;

                if (! $this->foodSafetyService->bisaDijangkau($donation, $jarakPerhitungan)) {
                    return null;
                }

                return [
                    'mitra' => $mitra,
                    'distance_km' => $jarak,
                    'estimated_travel_minutes' => $jarakPerhitungan !== null
                        ? $this->foodSafetyService->estimasiTempuhMenit($jarakPerhitungan)
                        : null,
                    'whatsapp_number' => $whatsappNumber,
                    'whatsapp_url' => $whatsappUrl,
                ];
            })
            ->filter()
            ->sortBy(fn (array $item): float => $item['distance_km'] ?? INF)
            ->take($limit)
            ->values();
    }

    /**
     * Membangun query dasar donasi tersedia yang masih berada dalam batas waktu pengambilan sesuai jalur.
     *
     * @return Builder<FoodDonation>
     */
    private function queryDonasiAktifUntukJalur(string $route, bool $withPic = true): Builder
    {
        $sekarang = Carbon::now();
        $batasDaurUlang = $sekarang->copy()->subHours((int) config('foodsafety.jendela_daur_ulang_jam', 24));

        $query = FoodDonation::query()
            ->where('status', 'tersedia')
            ->where('route', $route);

        if ($withPic) {
            $query->with('pic');
        }

        // Jalur distribusi memakai safe_until, sedangkan daur_ulang memakai created_at + jendela_daur_ulang_jam
        if ($route === 'daur_ulang') {
            $query->where('created_at', '>=', $batasDaurUlang);
        } else {
            $query->where('safe_until', '>=', $sekarang);
        }

        return $query;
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
