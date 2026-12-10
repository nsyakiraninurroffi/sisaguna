<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\FoodDonation;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DonationService
{
    public function __construct(
        private readonly FoodSafetyService $foodSafetyService,
        private readonly ImageSanitizerService $imageSanitizerService
    ) {}

    /**
     * Membuat donasi baru oleh PIC beserta perhitungan batas aman BGN dan pencatatan log aktivitas.
     *
     * @param  array<string, mixed>  $data
     */
    public function buat(User $pic, array $data): FoodDonation
    {
        $itemType = (string) ($data['item_type'] ?? 'makanan_matang');
        $kondisi = (string) $data['food_condition'];
        $cookedAt = $itemType === 'makanan_matang' ? ($data['cooked_at'] ?? null) : null;
        $expiryDate = $itemType === 'kemasan' ? ($data['expiry_date'] ?? null) : null;

        $safeUntil = $this->foodSafetyService->hitungBatasAman($itemType, $cookedAt, $expiryDate);
        $route = $this->foodSafetyService->tentukanJalur($kondisi, $safeUntil);
        $alasan = $this->foodSafetyService->alasanJalur($kondisi, $safeUntil, $itemType);

        $photoPath = null;
        if (! empty($data['photo']) && $data['photo'] instanceof UploadedFile) {
            // Simpan ke disk private dengan nama acak dan re-encode GD untuk menghapus EXIF
            $photoPath = $this->imageSanitizerService->simpanFotoPrivat($data['photo'], 'donations');
        }

        try {
            return DB::transaction(function () use (
                $pic,
                $data,
                $itemType,
                $kondisi,
                $cookedAt,
                $expiryDate,
                $safeUntil,
                $route,
                $alasan,
                $photoPath
            ): FoodDonation {
                $donation = FoodDonation::create([
                    'pic_id' => $pic->id,
                    'menu_name' => $data['menu_name'],
                    'portions' => (int) $data['portions'],
                    'item_type' => $itemType,
                    'food_condition' => $kondisi,
                    'served_at' => $cookedAt ?? now(),
                    'cooked_at' => $cookedAt,
                    'expiry_date' => $expiryDate,
                    'safe_until' => $safeUntil,
                    'photo_path' => $photoPath,
                    'notes' => $data['notes'] ?? null,
                    'declaration_confirmed' => (bool) ($data['declaration_confirmed'] ?? false),
                    'route' => $route,
                    'status' => 'tersedia',
                ]);

                $jalurLabel = $route === 'distribusi' ? 'distribusi' : 'daur ulang';

                // Catat status awal donasi ke activity_logs beserta jalur dan alasannya
                ActivityLog::create([
                    'user_id' => $pic->id,
                    'food_donation_id' => $donation->id,
                    'action' => 'donasi_dibuat',
                    'description' => "PIC {$pic->name} menambahkan donasi {$donation->menu_name} ({$donation->portions} porsi) melalui jalur {$jalurLabel}. Alasan: {$alasan}.",
                ]);

                return $donation;
            });
        } catch (Throwable $exception) {
            // Hapus file foto yang terlanjur tersimpan jika transaksi database gagal
            if ($photoPath !== null) {
                Storage::disk('private')->delete($photoPath);
            }

            throw $exception;
        }
    }

    /**
     * Mengambil daftar donasi milik PIC tertentu dengan eager loading dan paginasi.
     *
     * @return LengthAwarePaginator<int, FoodDonation>
     */
    public function daftarUntukPic(User $pic, int $perPage = 10): LengthAwarePaginator
    {
        return FoodDonation::query()
            ->with(['pic', 'claims.mitra'])
            ->where('pic_id', $pic->id)
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Memuat relasi detail donasi beserta log aktivitasnya.
     */
    public function detail(FoodDonation $donation): FoodDonation
    {
        return $donation->load(['pic', 'claims.mitra', 'activityLogs.user']);
    }

    /**
     * Mengambil ringkasan donasi dan 5 donasi terbaru milik PIC untuk ditampilkan di dashboard.
     *
     * @return array<string, mixed>
     */
    public function ringkasanDashboardPic(User $pic): array
    {
        $agregat = FoodDonation::query()
            ->where('pic_id', $pic->id)
            ->select('status')
            ->selectRaw('COUNT(*) as jumlah_donasi, COALESCE(SUM(portions), 0) as jumlah_porsi')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $daftarStatus = ['tersedia', 'diklaim', 'selesai', 'ditolak', 'kedaluwarsa'];
        $perStatus = [];
        $totalDonasi = 0;
        $totalPorsi = 0;

        foreach ($daftarStatus as $status) {
            $baris = $agregat->get($status);
            $jumlahDonasi = $baris ? (int) $baris->jumlah_donasi : 0;
            $jumlahPorsi = $baris ? (int) $baris->jumlah_porsi : 0;

            $perStatus[$status] = $jumlahDonasi;
            $totalDonasi += $jumlahDonasi;
            $totalPorsi += $jumlahPorsi;
        }

        $terbaru = FoodDonation::query()
            ->with(['pic'])
            ->where('pic_id', $pic->id)
            ->latest()
            ->limit(5)
            ->get();

        return [
            'total_donasi' => $totalDonasi,
            'total_porsi' => $totalPorsi,
            'per_status' => $perStatus,
            'terbaru' => $terbaru,
        ];
    }

    /**
     * Donasi milik PIC yang masih tersedia dan sisa waktunya di bawah ambang menit tertentu.
     * Diambil lewat query tersendiri agar tidak terbatas pada 5 donasi terbaru.
     *
     * @return Collection<int, FoodDonation>
     */
    public function donasiMendesakPic(User $pic, int $menit = 30): Collection
    {
        $sekarang = now();
        $ambang = $sekarang->copy()->addMinutes($menit);
        $jendelaJam = (int) config('foodsafety.jendela_daur_ulang_jam', 24);

        return FoodDonation::query()
            ->where('pic_id', $pic->id)
            ->where('status', 'tersedia')
            ->where(function ($query) use ($sekarang, $ambang, $jendelaJam): void {
                $query->where(function ($sub) use ($sekarang, $ambang): void {
                    $sub->where('route', 'distribusi')
                        ->whereBetween('safe_until', [$sekarang, $ambang]);
                })->orWhere(function ($sub) use ($sekarang, $ambang, $jendelaJam): void {
                    $sub->where('route', 'daur_ulang')
                        ->whereBetween('created_at', [
                            $sekarang->copy()->subHours($jendelaJam),
                            $ambang->copy()->subHours($jendelaJam),
                        ]);
                });
            })
            ->orderBy('safe_until')
            ->limit(10)
            ->get();
    }

    /**
     * Menyusun pesan sukses setelah donasi disimpan beserta jalur, alasanJalur(), batas waktu, dan sisa waktu.
     */
    public function pesanSuksesPembuatan(FoodDonation $donation): string
    {
        $jalurLabel = $donation->route === 'distribusi' ? 'distribusi' : 'daur ulang';
        $alasan = $this->foodSafetyService->alasanJalur(
            $donation->food_condition,
            $donation->safe_until,
            $donation->item_type ?? 'makanan_matang'
        );
        $batasAmbil = $this->foodSafetyService->batasWaktuAmbil($donation);
        $sisaMenit = $this->foodSafetyService->sisaMenitAmbil($donation);
        $labelBatas = $donation->route === 'daur_ulang' ? 'Batas pengambilan' : 'Batas aman';

        return "Donasi berhasil disimpan pada jalur {$jalurLabel}. Alasan: {$alasan}. {$labelBatas} hingga {$batasAmbil->format('d/m/Y H:i')} WIB (sisa waktu: {$sisaMenit} menit).";
    }
}
