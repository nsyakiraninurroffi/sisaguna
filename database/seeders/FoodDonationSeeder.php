<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use App\Services\ClaimService;
use App\Services\DonationService;
use App\Services\FoodSafetyService;
use App\Services\HaversineService;
use App\Services\ImpactService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class FoodDonationSeeder extends Seeder
{
    private const HISTORIS_MARKER = FoodDonation::PENANDA_DATA_CONTOH;

    /**
     * Mengisi data donasi demo aktif saat ini serta sekitar 150 donasi historis selama 8 minggu terakhir
     * secara idempoten dan cepat agar grafik dashboard dampak dan daftar data terisi realistis.
     */
    public function run(): void
    {
        $pic = User::query()->where('email', 'pic@foodrescue.test')->first();
        $mitraDistribusi1 = User::query()->where('email', 'distribusi1@foodrescue.test')->first();
        $mitraDistribusi2 = User::query()->where('email', 'distribusi2@foodrescue.test')->first();
        $mitraDaurUlang = User::query()->where('email', 'daurulang@foodrescue.test')->first();

        if (! $pic || ! $mitraDistribusi1 || ! $mitraDistribusi2 || ! $mitraDaurUlang) {
            return;
        }

        // Langkah 1: isi 9 donasi aktif hari ini jika tabel masih benar-benar kosong
        if (! FoodDonation::query()->exists()) {
            $this->isiDonasiAktifDemo(
                $pic,
                $mitraDistribusi1,
                $mitraDistribusi2,
                $mitraDaurUlang
            );
        }

        // Langkah 2: isi donasi historis 8 minggu hingga total sekitar 150 donasi (idempoten)
        if (! FoodDonation::query()->where('notes', 'like', self::HISTORIS_MARKER.'%')->exists()) {
            $this->isiDonasiHistoris(
                $pic,
                $mitraDistribusi1,
                $mitraDistribusi2,
                $mitraDaurUlang,
                141
            );
        }

        Cache::forget(ImpactService::CACHE_KEY);
    }

    /**
     * Mengganti donasi aktif demo dengan set baru yang waktunya dihitung dari sekarang.
     *
     * Donasi historis 8 minggu (penanda `[Historis 8 Minggu]`) tidak disentuh. Donasi lain beserta
     * klaimnya dihapus, termasuk fotonya, lalu 9 donasi demo dibuat ulang sehingga selalu ada yang
     * masih dalam jendela aman 4 jam saat demo atau penilaian berlangsung.
     */
    public function segarkanDonasiAktif(): int
    {
        [$pic, $distribusi1, $distribusi2, $daurUlang] = $this->akunDemo();

        if (! $pic || ! $distribusi1 || ! $distribusi2 || ! $daurUlang) {
            return 0;
        }

        $lama = FoodDonation::query()
            ->where(fn ($q) => $q->whereNull('notes')->orWhere('notes', 'not like', self::HISTORIS_MARKER.'%'));

        foreach ((clone $lama)->whereNotNull('photo_path')->pluck('photo_path') as $foto) {
            Storage::disk('private')->delete($foto);
        }
        $lama->delete();

        $this->isiDonasiAktifDemo($pic, $distribusi1, $distribusi2, $daurUlang);
        Cache::forget(ImpactService::CACHE_KEY);

        return FoodDonation::query()
            ->where(fn ($q) => $q->whereNull('notes')->orWhere('notes', 'not like', self::HISTORIS_MARKER.'%'))
            ->count();
    }

    /**
     * Akun demo yang dipakai seeder: PIC, dua mitra distribusi, dan satu mitra daur ulang.
     *
     * @return array{0: ?User, 1: ?User, 2: ?User, 3: ?User}
     */
    private function akunDemo(): array
    {
        $cari = fn (string $email): ?User => User::query()->where('email', $email)->first();

        return [
            $cari('pic@foodrescue.test'),
            $cari('distribusi1@foodrescue.test'),
            $cari('distribusi2@foodrescue.test'),
            $cari('daurulang@foodrescue.test'),
        ];
    }

    /**
     * Mengisi 9 donasi demo hari ini agar daftar PIC & Mitra langsung memiliki data aktif.
     */
    private function isiDonasiAktifDemo(
        User $pic,
        User $mitraDistribusi1,
        User $mitraDistribusi2,
        User $mitraDaurUlang
    ): void {
        $donationService = app(DonationService::class);
        $claimService = app(ClaimService::class);

        // Donasi tersedia jalur distribusi
        $donationService->buat($pic, [
            'menu_name' => 'Nasi Ayam Goreng dan Tumis Buncis',
            'portions' => 40,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => now()->subMinutes(45),
            'notes' => 'Disimpan dalam ompreng tertutup di ruang UKS.',
            'declaration_confirmed' => true,
        ]);

        $donationService->buat($pic, [
            'menu_name' => 'Nasi Telur Balado dan Sayur Sop',
            'portions' => 25,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => now()->subMinutes(90),
            'notes' => 'Masih hangat dan tersegel rapi.',
            'declaration_confirmed' => true,
        ]);

        $donationService->buat($pic, [
            'menu_name' => 'Susu UHT Kotak dan Biskuit Gandum',
            'portions' => 60,
            'item_type' => 'kemasan',
            'food_condition' => 'tersegel',
            'expiry_date' => now()->addDays(3)->toDateString(),
            'notes' => 'Kardus belum dibuka.',
            'declaration_confirmed' => true,
        ]);

        // Donasi tersedia jalur daur ulang (kondisi dibuka/disajikan, masih dalam jendela 24 jam)
        $donationService->buat($pic, [
            'menu_name' => 'Nasi Ikan Kembung Goreng dan Capcay',
            'portions' => 20,
            'item_type' => 'makanan_matang',
            'food_condition' => 'dibuka',
            'cooked_at' => now()->subHour(),
            'notes' => 'Ompreng sudah dibuka.',
            'declaration_confirmed' => false,
        ]);

        $donationService->buat($pic, [
            'menu_name' => 'Nasi Semur Daging dan Oseng Tempe',
            'portions' => 30,
            'item_type' => 'makanan_matang',
            'food_condition' => 'disajikan',
            'cooked_at' => now()->subMinutes(75),
            'notes' => 'Sisa makanan yang sudah disajikan di meja makan siswa.',
            'declaration_confirmed' => false,
        ]);

        // Donasi yang sudah melewati batas 4 jam sejak matang
        $donationService->buat($pic, [
            'menu_name' => 'Nasi Sayur Lodeh dan Tahu Bacem',
            'portions' => 15,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => now()->subHours(5),
            'notes' => 'Sudah lewat 4 jam sejak matang.',
            'declaration_confirmed' => false,
        ]);

        // Donasi yang sudah diklaim (status klaim: menunggu)
        $donasiDiklaim = $donationService->buat($pic, [
            'menu_name' => 'Nasi Rendang dan Sayur Daun Singkong',
            'portions' => 35,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => now()->subMinutes(50),
            'notes' => 'Siap dijemput di pos satpam sekolah.',
            'declaration_confirmed' => true,
        ]);
        $claimService->klaim($mitraDistribusi1, $donasiDiklaim);

        // Donasi distribusi yang sudah selesai serah terima
        $donasiSelesaiDistribusi = $donationService->buat($pic, [
            'menu_name' => 'Paket Roti Gandum dan Buah Pisang',
            'portions' => 50,
            'item_type' => 'kemasan',
            'food_condition' => 'tersegel',
            'expiry_date' => now()->addDays(2)->toDateString(),
            'notes' => 'Sudah diserahterimakan.',
            'declaration_confirmed' => true,
        ]);
        $klaimSelesaiDistribusi = $claimService->klaim($mitraDistribusi2, $donasiSelesaiDistribusi);
        $claimService->selesaikan($mitraDistribusi2, $klaimSelesaiDistribusi);

        // Donasi daur ulang yang sudah selesai serah terima
        $donasiSelesaiDaurUlang = $donationService->buat($pic, [
            'menu_name' => 'Nasi Opor Ayam dan Labu Siam',
            'portions' => 18,
            'item_type' => 'makanan_matang',
            'food_condition' => 'disajikan',
            'cooked_at' => now()->subMinutes(90),
            'notes' => 'Diolah menjadi pakan maggot.',
            'declaration_confirmed' => false,
        ]);
        $klaimSelesaiDaurUlang = $claimService->klaim($mitraDaurUlang, $donasiSelesaiDaurUlang);
        $claimService->selesaikan($mitraDaurUlang, $klaimSelesaiDaurUlang);
    }

    /**
     * Mengisi batch donasi historis selama 8 minggu terakhir secara deterministik dan cepat
     * memakai batch insert di dalam satu transaksi database.
     */
    private function isiDonasiHistoris(
        User $pic,
        User $mitraDistribusi1,
        User $mitraDistribusi2,
        User $mitraDaurUlang,
        int $jumlahTarget
    ): void {
        $foodSafety = app(FoodSafetyService::class);
        $haversine = app(HaversineService::class);
        $sekarang = Carbon::now(config('app.timezone'));

        $jarakDistribusi1 = $this->hitungJarak($haversine, $pic, $mitraDistribusi1);
        $jarakDistribusi2 = $this->hitungJarak($haversine, $pic, $mitraDistribusi2);
        $jarakDaurUlang = $this->hitungJarak($haversine, $pic, $mitraDaurUlang);

        $daftarMenu = [
            'Nasi Ayam Bakar dan Lalapan',
            'Nasi Ikan Kembung Balado dan Sayur Asem',
            'Nasi Telur Dadar dan Tumis Kangkung',
            'Nasi Daging Teriyaki dan Tumis Brokoli',
            'Nasi Soto Ayam dan Perkedel Kentang',
            'Nasi Goreng Kampung dan Telur Ceplok',
            'Nasi Pepes Ikan dan Urap Sayur',
            'Nasi Ayam Kecap dan Tumis Taoge',
            'Nasi Rolade Daging dan Sup Wortel',
            'Nasi Ikan Tongkol Suwir dan Sayur Bayam',
            'Nasi Empal Daging dan Sayur Bening',
            'Nasi Ayam Semur dan Cah Sawi Hijau',
            'Susu UHT Kotak dan Biskuit Gandum',
            'Paket Roti Isi Cokelat dan Buah Jeruk',
            'Susu Steril Kaleng dan Kue Bolu Kukus',
            'Paket Sari Kacang Hijau dan Roti Tawar',
        ];

        $donationRows = [];
        $metaPerUrutan = [];
        $markerUnik = self::HISTORIS_MARKER.' ';

        for ($i = 0; $i < $jumlahTarget; $i++) {
            // Sebar merata pada minggu ke-7 sampai minggu ke-0 (minggu ini)
            $mingguOffset = intdiv($i * 8, $jumlahTarget);
            $hariDalamMinggu = $i % 5; // Senin - Jumat
            $jamPosting = 11 + ($i % 3); // 11:00 - 13:00 WIB

            $createdAt = $sekarang->copy()
                ->startOfWeek()
                ->subWeeks(7 - $mingguOffset)
                ->addDays($hariDalamMinggu)
                ->setTime($jamPosting, ($i * 7) % 60, 0);

            // Jika jadwal hari pada minggu berjalan masih di masa depan, mundurkan ke kemarin
            if ($createdAt->greaterThan($sekarang)) {
                $createdAt = $sekarang->copy()->subHours(26 + ($i % 20));
            }

            $skenario = $i % 10;
            $menuIndex = $i % count($daftarMenu);
            $isKemasan = $menuIndex >= 12;

            if ($skenario <= 5) {
                // 60% jalur distribusi: mayoritas selesai, sebagian kecil kedaluwarsa
                $route = 'distribusi';
                $kondisi = 'tersegel';
                $status = $skenario === 5 ? 'kedaluwarsa' : 'selesai';
                $cookedAt = $isKemasan ? null : $createdAt->copy()->subMinutes(45 + ($i % 45));
                $expiryDate = $isKemasan ? $createdAt->copy()->addDays(5)->toDateString() : null;
                $declarationConfirmed = true;
            } else {
                // 40% jalur daur_ulang: campuran selesai, kedaluwarsa, dan ditolak final
                $route = 'daur_ulang';
                $kondisi = $skenario === 6 ? 'tersegel' : ($skenario === 7 ? 'dibuka' : 'disajikan');
                $status = match ($skenario) {
                    6, 7 => 'selesai',
                    8 => 'kedaluwarsa',
                    default => 'ditolak',
                };
                $cookedAt = $isKemasan
                    ? null
                    : ($kondisi === 'tersegel'
                        ? $createdAt->copy()->subHours(5)
                        : $createdAt->copy()->subMinutes(70));
                $expiryDate = $isKemasan ? $createdAt->copy()->subDay()->toDateString() : null;
                $declarationConfirmed = false;
            }

            $itemType = $isKemasan ? 'kemasan' : 'makanan_matang';
            $safeUntil = $foodSafety->hitungBatasAman($itemType, $cookedAt, $expiryDate);
            $portions = 15 + (($i * 7) % 45);
            $menuName = $daftarMenu[$menuIndex];

            $donationRows[] = [
                'pic_id' => $pic->id,
                'menu_name' => $menuName,
                'portions' => $portions,
                'item_type' => $itemType,
                'food_condition' => $kondisi,
                'served_at' => ($cookedAt ?? $createdAt)->toDateTimeString(),
                'cooked_at' => $cookedAt?->toDateTimeString(),
                'expiry_date' => $expiryDate,
                'safe_until' => $safeUntil->toDateTimeString(),
                'photo_path' => null,
                'notes' => $markerUnik.'Batch #'.($i + 1),
                'declaration_confirmed' => $declarationConfirmed,
                'route' => $route,
                'status' => $status,
                'created_at' => $createdAt->toDateTimeString(),
                'updated_at' => $createdAt->copy()->addHours(2)->toDateTimeString(),
            ];

            $metaPerUrutan[] = [
                'menu_name' => $menuName,
                'portions' => $portions,
                'route' => $route,
                'status' => $status,
                'created_at' => $createdAt,
                'use_distribusi_1' => ($i % 2) === 0,
            ];
        }

        DB::transaction(function () use (
            $donationRows,
            $metaPerUrutan,
            $pic,
            $mitraDistribusi1,
            $mitraDistribusi2,
            $mitraDaurUlang,
            $jarakDistribusi1,
            $jarakDistribusi2,
            $jarakDaurUlang
        ): void {
            $idSebelumInsert = (int) (FoodDonation::query()->max('id') ?? 0);
            FoodDonation::query()->insert($donationRows);

            $insertedDonations = FoodDonation::query()
                ->where('id', '>', $idSebelumInsert)
                ->orderBy('id')
                ->get(['id']);

            $claimRows = [];
            $logRows = [];

            foreach ($insertedDonations as $index => $donation) {
                $meta = $metaPerUrutan[$index];
                $createdAt = $meta['created_at'];
                $jalurLabel = $meta['route'] === 'distribusi' ? 'distribusi' : 'daur ulang';

                $logRows[] = [
                    'user_id' => $pic->id,
                    'food_donation_id' => $donation->id,
                    'action' => 'donasi_dibuat',
                    'description' => "PIC {$pic->name} menambahkan donasi historis {$meta['menu_name']} ({$meta['portions']} porsi) melalui jalur {$jalurLabel}.",
                    'created_at' => $createdAt->toDateTimeString(),
                    'updated_at' => $createdAt->toDateTimeString(),
                ];

                if ($meta['status'] === 'kedaluwarsa') {
                    $expiredAt = $createdAt->copy()->addHours(5);
                    $logRows[] = [
                        'user_id' => null,
                        'food_donation_id' => $donation->id,
                        'action' => 'donasi_kedaluwarsa',
                        'description' => "Sistem menandai donasi {$meta['menu_name']} kedaluwarsa karena melewati batas waktu pengambilan.",
                        'created_at' => $expiredAt->toDateTimeString(),
                        'updated_at' => $expiredAt->toDateTimeString(),
                    ];

                    continue;
                }

                $mitra = $meta['route'] === 'distribusi'
                    ? ($meta['use_distribusi_1'] ? $mitraDistribusi1 : $mitraDistribusi2)
                    : $mitraDaurUlang;

                $distanceKm = $meta['route'] === 'distribusi'
                    ? ($meta['use_distribusi_1'] ? $jarakDistribusi1 : $jarakDistribusi2)
                    : $jarakDaurUlang;

                $claimedAt = $createdAt->copy()->addMinutes(25);
                $pickedUpAt = $meta['status'] === 'selesai' ? $claimedAt->copy()->addMinutes(35) : null;
                $rejectReason = $meta['status'] === 'ditolak' ? 'Tekstur makanan sudah berair saat dicek di lokasi.' : null;

                $claimRows[] = [
                    'food_donation_id' => $donation->id,
                    'mitra_id' => $mitra->id,
                    'status' => $meta['status'],
                    'distance_km' => $distanceKm,
                    'claimed_at' => $claimedAt->toDateTimeString(),
                    'picked_up_at' => $pickedUpAt?->toDateTimeString(),
                    'reject_reason' => $rejectReason,
                    'created_at' => $claimedAt->toDateTimeString(),
                    'updated_at' => ($pickedUpAt ?? $claimedAt)->toDateTimeString(),
                ];

                $logRows[] = [
                    'user_id' => $mitra->id,
                    'food_donation_id' => $donation->id,
                    'action' => 'donasi_diklaim',
                    'description' => "Mitra {$mitra->name} mengklaim donasi {$meta['menu_name']} ({$meta['portions']} porsi).",
                    'created_at' => $claimedAt->toDateTimeString(),
                    'updated_at' => $claimedAt->toDateTimeString(),
                ];

                if ($meta['status'] === 'selesai' && $pickedUpAt !== null) {
                    $logRows[] = [
                        'user_id' => $mitra->id,
                        'food_donation_id' => $donation->id,
                        'action' => 'serah_terima_selesai',
                        'description' => "Mitra {$mitra->name} menandai serah terima donasi {$meta['menu_name']} selesai.",
                        'created_at' => $pickedUpAt->toDateTimeString(),
                        'updated_at' => $pickedUpAt->toDateTimeString(),
                    ];
                } elseif ($meta['status'] === 'ditolak') {
                    $rejectedAt = $claimedAt->copy()->addMinutes(30);
                    $logRows[] = [
                        'user_id' => $mitra->id,
                        'food_donation_id' => $donation->id,
                        'action' => 'serah_terima_ditolak',
                        'description' => "Mitra {$mitra->name} menolak serah terima donasi {$meta['menu_name']} pada jalur daur_ulang. Alasan: {$rejectReason}",
                        'created_at' => $rejectedAt->toDateTimeString(),
                        'updated_at' => $rejectedAt->toDateTimeString(),
                    ];
                }
            }

            if ($claimRows !== []) {
                foreach (array_chunk($claimRows, 100) as $chunk) {
                    Claim::query()->insert($chunk);
                }
            }

            if ($logRows !== []) {
                foreach (array_chunk($logRows, 200) as $chunk) {
                    ActivityLog::query()->insert($chunk);
                }
            }
        });

        // Riwayat tidak boleh "dari masa depan": updated_at melewati sekarang akan menutupi
        // perubahan nyata pada pembaruan langsung (MAX(updated_at) tertahan di nilai masa depan).
        $sekarang = now()->toDateTimeString();
        FoodDonation::query()->where('updated_at', '>', $sekarang)->update(['updated_at' => $sekarang]);
        Claim::query()->where('updated_at', '>', $sekarang)->update(['updated_at' => $sekarang]);
    }

    /**
     * Menghitung jarak Haversine dua digit desimal antara PIC dan mitra.
     */
    private function hitungJarak(HaversineService $haversine, User $pic, User $mitra): float
    {
        return round(
            $haversine->hitungJarakKm(
                (float) $pic->latitude,
                (float) $pic->longitude,
                (float) $mitra->latitude,
                (float) $mitra->longitude
            ),
            2
        );
    }
}
