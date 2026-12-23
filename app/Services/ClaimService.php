<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClaimService
{
    public function __construct(
        private readonly HaversineService $haversineService,
        private readonly FoodSafetyService $foodSafetyService,
        private readonly DonationExpiryService $donationExpiryService
    ) {}

    /**
     * Memproses klaim donasi oleh mitra dengan penguncian baris donasi (lockForUpdate)
     * agar dua klaim bersamaan hanya meloloskan satu mitra.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function klaim(User $mitra, FoodDonation $donasi): Claim
    {
        if ($mitra->role !== 'mitra' || ! $mitra->is_verified) {
            throw new AuthorizationException('Akun mitra belum terverifikasi untuk melakukan klaim.');
        }

        return DB::transaction(function () use ($mitra, $donasi): Claim {
            // Kunci baris donasi di dalam transaksi untuk mencegah race condition klaim ganda
            /** @var FoodDonation $lockedDonation */
            $lockedDonation = FoodDonation::query()
                ->with('pic')
                ->whereKey($donasi->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedDonation->status !== 'tersedia') {
                throw ValidationException::withMessages([
                    'claim' => 'Donasi ini sudah diklaim atau tidak lagi tersedia.',
                ]);
            }

            if ($this->foodSafetyService->sudahLewatBatasAmbil($lockedDonation)) {
                $pesan = $lockedDonation->route === 'daur_ulang'
                    ? 'Donasi ini sudah melewati batas waktu pengambilan daur ulang.'
                    : 'Donasi ini sudah melewati batas waktu aman.';

                throw ValidationException::withMessages([
                    'claim' => $pesan,
                ]);
            }

            if ($lockedDonation->route !== $mitra->mitra_type) {
                throw ValidationException::withMessages([
                    'claim' => 'Jalur donasi ini tidak sesuai dengan tipe kemitraan Anda.',
                ]);
            }

            $distanceKm = $this->hitungJarakKm($mitra, $lockedDonation);

            if (! $this->foodSafetyService->bisaDijangkau($lockedDonation, $distanceKm)) {
                $estimasiMenit = $this->foodSafetyService->estimasiTempuhMenit((float) $distanceKm);

                throw ValidationException::withMessages([
                    'claim' => "Donasi ini mungkin tidak sempat diambil sebelum batas waktu habis (estimasi tempuh {$estimasiMenit} menit).",
                ]);
            }

            $claim = Claim::create([
                'food_donation_id' => $lockedDonation->id,
                'mitra_id' => $mitra->id,
                'status' => 'menunggu',
                'distance_km' => $distanceKm,
                'claimed_at' => Carbon::now(),
            ]);

            $lockedDonation->update([
                'status' => 'diklaim',
            ]);

            // Catat perubahan status donasi ke activity_logs
            ActivityLog::create([
                'user_id' => $mitra->id,
                'food_donation_id' => $lockedDonation->id,
                'action' => 'donasi_diklaim',
                'description' => "Mitra {$mitra->name} mengklaim donasi {$lockedDonation->menu_name} ({$lockedDonation->portions} porsi).",
            ]);

            return $claim;
        });
    }

    /**
     * Mengonfirmasi serah terima donasi selesai oleh mitra pemilik klaim.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function selesaikan(User $mitra, Claim $claim): Claim
    {
        $hasil = DB::transaction(function () use ($mitra, $claim): ?Claim {
            /** @var Claim $lockedClaim */
            $lockedClaim = Claim::query()
                ->whereKey($claim->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedClaim->mitra_id !== $mitra->id) {
                throw new AuthorizationException('Anda tidak berhak memproses klaim milik mitra lain.');
            }

            if ($lockedClaim->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'claim' => 'Klaim ini sudah diproses sebelumnya.',
                ]);
            }

            /** @var FoodDonation $lockedDonation */
            $lockedDonation = FoodDonation::query()
                ->whereKey($lockedClaim->food_donation_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Serah terima tidak boleh dikonfirmasi setelah batas waktu, walaupun scheduler belum berjalan.
            // Donasi ditandai kedaluwarsa di sini juga dan hasilnya tetap tersimpan (commit) sebelum galat dilempar.
            if ($this->foodSafetyService->sudahLewatBatasAmbil($lockedDonation)) {
                $this->donationExpiryService->tandaiSatuKedaluwarsa($lockedDonation->id);

                return null;
            }

            $lockedClaim->update([
                'status' => 'selesai',
                'picked_up_at' => Carbon::now(),
            ]);

            $lockedDonation->update([
                'status' => 'selesai',
            ]);

            // Catat perubahan status selesai serah terima ke activity_logs
            ActivityLog::create([
                'user_id' => $mitra->id,
                'food_donation_id' => $lockedDonation->id,
                'action' => 'serah_terima_selesai',
                'description' => "Mitra {$mitra->name} menandai serah terima donasi {$lockedDonation->menu_name} selesai.",
            ]);

            return $lockedClaim;
        });

        if ($hasil === null) {
            throw ValidationException::withMessages([
                'claim' => 'Batas waktu pengambilan sudah lewat. Klaim dibatalkan dan donasi ditandai kedaluwarsa.',
            ]);
        }

        return $hasil;
    }

    /**
     * Menolak serah terima donasi dengan alasan wajib dan mencatatnya ke activity_logs.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function tolak(User $mitra, Claim $claim, string $alasan): Claim
    {
        return DB::transaction(function () use ($mitra, $claim, $alasan): Claim {
            /** @var Claim $lockedClaim */
            $lockedClaim = Claim::query()
                ->whereKey($claim->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedClaim->mitra_id !== $mitra->id) {
                throw new AuthorizationException('Anda tidak berhak memproses klaim milik mitra lain.');
            }

            if ($lockedClaim->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'claim' => 'Klaim ini sudah diproses sebelumnya.',
                ]);
            }

            /** @var FoodDonation $lockedDonation */
            $lockedDonation = FoodDonation::query()
                ->whereKey($lockedClaim->food_donation_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedClaim->update([
                'status' => 'ditolak',
                'reject_reason' => $alasan,
            ]);

            if ($lockedDonation->route === 'distribusi') {
                // Reroute donasi distribusi yang ditolak menjadi daur_ulang dan tersedia kembali untuk mitra daur ulang
                $lockedDonation->update([
                    'route' => 'daur_ulang',
                    'status' => 'tersedia',
                ]);

                $deskripsi = "Mitra {$mitra->name} menolak serah terima donasi {$lockedDonation->menu_name}. Jalur diubah dari distribusi ke daur_ulang (status tersedia). Alasan: {$alasan}.";
            } else {
                // Jika jalur sudah daur_ulang, penolakan bersifat final
                $lockedDonation->update([
                    'status' => 'ditolak',
                ]);

                $deskripsi = "Mitra {$mitra->name} menolak serah terima donasi {$lockedDonation->menu_name} pada jalur daur_ulang (status final ditolak). Alasan: {$alasan}.";
            }

            // Catat penolakan serah terima beserta perubahan jalur dan alasannya ke activity_logs
            ActivityLog::create([
                'user_id' => $mitra->id,
                'food_donation_id' => $lockedDonation->id,
                'action' => 'serah_terima_ditolak',
                'description' => $deskripsi,
            ]);

            return $lockedClaim;
        });
    }

    /**
     * Membatalkan klaim yang belum diambil atas permintaan mitra pemilik klaim.
     *
     * Donasi kembali tersedia untuk mitra lain selama masih dalam batas aman. Bila batas sudah
     * lewat, donasi langsung ditandai kedaluwarsa sehingga makanan tidak pernah kembali ke daftar
     * dalam keadaan lewat batas. Pembatalan tercatat di activity_logs.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function batalkan(User $mitra, Claim $claim): Claim
    {
        return DB::transaction(function () use ($mitra, $claim): Claim {
            /** @var Claim $lockedClaim */
            $lockedClaim = Claim::query()
                ->whereKey($claim->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedClaim->mitra_id !== $mitra->id) {
                throw new AuthorizationException('Anda tidak berhak membatalkan klaim milik mitra lain.');
            }

            if ($lockedClaim->status !== 'menunggu') {
                throw ValidationException::withMessages([
                    'claim' => 'Hanya klaim yang masih menunggu yang bisa dibatalkan.',
                ]);
            }

            /** @var FoodDonation $lockedDonation */
            $lockedDonation = FoodDonation::query()
                ->whereKey($lockedClaim->food_donation_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedClaim->update(['status' => 'dibatalkan']);

            if ($this->foodSafetyService->sudahLewatBatasAmbil($lockedDonation)) {
                $lockedDonation->update(['status' => 'kedaluwarsa']);
                $akibat = 'Donasi sudah melewati batas waktu sehingga ditandai kedaluwarsa.';
            } else {
                $lockedDonation->update(['status' => 'tersedia']);
                $akibat = 'Donasi kembali tersedia untuk mitra lain.';
            }

            ActivityLog::create([
                'user_id' => $mitra->id,
                'food_donation_id' => $lockedDonation->id,
                'action' => 'klaim_dibatalkan',
                'description' => "Mitra {$mitra->name} membatalkan klaim donasi {$lockedDonation->menu_name}. {$akibat}",
            ]);

            return $lockedClaim;
        });
    }

    /**
     * Mengambil riwayat klaim milik mitra dengan eager loading donasi beserta PIC dan paginasi.
     *
     * @return LengthAwarePaginator<int, Claim>
     */
    public function daftarKlaimUntukMitra(User $mitra, int $perPage = 10): LengthAwarePaginator
    {
        return Claim::query()
            ->with(['foodDonation.pic'])
            ->where('mitra_id', $mitra->id)
            ->latest('claimed_at')
            ->paginate($perPage);
    }

    /**
     * Mengambil ringkasan jumlah klaim milik mitra berdasarkan status (selesai, ditolak, menunggu).
     *
     * @return array<string, int>
     */
    public function ringkasanDashboardMitra(User $mitra): array
    {
        $agregat = Claim::query()
            ->where('mitra_id', $mitra->id)
            ->select('status')
            ->selectRaw('COUNT(*) as jumlah_klaim')
            ->groupBy('status')
            ->pluck('jumlah_klaim', 'status');

        return [
            'selesai' => (int) ($agregat['selesai'] ?? 0),
            'ditolak' => (int) ($agregat['ditolak'] ?? 0),
            'menunggu' => (int) ($agregat['menunggu'] ?? 0),
        ];
    }

    /**
     * Mengambil klaim mitra yang masih menunggu penjemputan, dari yang paling lama diklaim.
     *
     * @return Collection<int, Claim>
     */
    public function klaimMenunggu(User $mitra, int $limit = 10): Collection
    {
        return Claim::query()
            ->with(['foodDonation.pic'])
            ->where('mitra_id', $mitra->id)
            ->where('status', 'menunggu')
            ->oldest('claimed_at')
            ->limit($limit)
            ->get();
    }

    /**
     * Menghitung jarak km antara PIC pemilik donasi dan mitra (dibulatkan 2 angka desimal).
     */
    private function hitungJarakKm(User $mitra, FoodDonation $donation): ?float
    {
        $pic = $donation->pic;

        if ($pic === null
            || $pic->latitude === null
            || $pic->longitude === null
            || $mitra->latitude === null
            || $mitra->longitude === null) {
            return null;
        }

        return round(
            $this->haversineService->hitungJarakKm(
                (float) $pic->latitude,
                (float) $pic->longitude,
                (float) $mitra->latitude,
                (float) $mitra->longitude
            ),
            2
        );
    }
}
