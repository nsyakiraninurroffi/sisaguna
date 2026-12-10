<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AdminService
{
    /**
     * Mengambil daftar seluruh pengguna ber-role mitra dengan paginasi.
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function daftarMitra(int $perPage = 10): LengthAwarePaginator
    {
        return User::query()
            ->where('role', 'mitra')
            ->orderBy('is_verified')
            ->orderBy('name')
            ->paginate($perPage);
    }

    /**
     * Memverifikasi akun mitra dan mencatatnya ke activity_logs.
     */
    public function verifikasiMitra(User $admin, User $mitra): User
    {
        return $this->ubahStatusVerifikasi($admin, $mitra, true, 'mitra_diverifikasi');
    }

    /**
     * Mencabut verifikasi akun mitra dan mencatatnya ke activity_logs.
     */
    public function cabutVerifikasiMitra(User $admin, User $mitra): User
    {
        return $this->ubahStatusVerifikasi($admin, $mitra, false, 'verifikasi_mitra_dicabut');
    }

    /**
     * Mengambil daftar activity_logs terbaru beserta relasi user dan donasi dengan filter aksi.
     *
     * @return LengthAwarePaginator<int, ActivityLog>
     */
    public function daftarLog(?string $action = null, int $perPage = 20): LengthAwarePaginator
    {
        return ActivityLog::query()
            ->with(['user', 'foodDonation'])
            ->when($action !== null && $action !== '', function ($query) use ($action): void {
                $query->where('action', $action);
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Mengambil daftar aksi unik yang tercatat di activity_logs untuk opsi filter.
     *
     * @return Collection<int, string>
     */
    public function daftarAksiLog(): Collection
    {
        return ActivityLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');
    }

    /**
     * Helper bersama untuk mengubah status is_verified mitra di dalam transaksi dan mencatat log.
     */
    private function ubahStatusVerifikasi(User $admin, User $mitra, bool $statusBaru, string $aksiLog): User
    {
        return DB::transaction(function () use ($admin, $mitra, $statusBaru, $aksiLog): User {
            /** @var User $lockedMitra */
            $lockedMitra = User::query()
                ->whereKey($mitra->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Ubah is_verified secara eksplisit agar tidak bergantung pada mass assignment
            $lockedMitra->is_verified = $statusBaru;
            $lockedMitra->save();

            $aksiLabel = $statusBaru ? 'memverifikasi' : 'mencabut verifikasi';
            $namaOrganisasi = $lockedMitra->organization_name ?: $lockedMitra->name;

            ActivityLog::create([
                'user_id' => $admin->id,
                'food_donation_id' => null,
                'action' => $aksiLog,
                'description' => "Admin {$admin->name} {$aksiLabel} mitra {$namaOrganisasi}.",
            ]);

            if (! $statusBaru) {
                $this->batalkanKlaimMenunggu($admin, $lockedMitra);
            }

            return $lockedMitra;
        });
    }

    /**
     * Membatalkan klaim yang belum diambil milik mitra yang dicabut verifikasinya,
     * lalu mengembalikan donasinya agar bisa diklaim mitra lain.
     */
    private function batalkanKlaimMenunggu(User $admin, User $mitra): void
    {
        $klaimMenunggu = Claim::query()
            ->where('mitra_id', $mitra->id)
            ->where('status', 'menunggu')
            ->lockForUpdate()
            ->get();

        foreach ($klaimMenunggu as $klaim) {
            /** @var FoodDonation $donasi */
            $donasi = FoodDonation::query()
                ->whereKey($klaim->food_donation_id)
                ->lockForUpdate()
                ->firstOrFail();

            $klaim->update(['status' => 'dibatalkan']);

            if ($donasi->status !== 'diklaim') {
                continue;
            }

            $donasi->update(['status' => 'tersedia']);

            $namaMitra = $mitra->organization_name ?: $mitra->name;

            ActivityLog::create([
                'user_id' => $admin->id,
                'food_donation_id' => $donasi->id,
                'action' => 'klaim_dibatalkan',
                'description' => "Klaim {$namaMitra} atas donasi {$donasi->menu_name} dibatalkan karena verifikasi mitra dicabut. Donasi tersedia kembali.",
            ]);
        }
    }
}
