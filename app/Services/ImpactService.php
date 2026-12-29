<?php

namespace App\Services;

use App\Models\FoodDonation;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class ImpactService
{
    public const CACHE_KEY = 'admin_impact_dashboard';

    public const CACHE_TTL_SECONDS = 60;

    /**
     * Mengambil ringkasan dampak penyelamatan pangan dan tren 8 minggu terakhir (di-cache 60 detik).
     *
     * @return array<string, mixed>
     */
    public function ringkasanDampak(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->hitungRingkasanDampak()
        );
    }

    /**
     * Menghitung statistik dampak keseluruhan dan tren mingguan dari query agregat Eloquent.
     *
     * @return array<string, mixed>
     */
    private function hitungRingkasanDampak(): array
    {
        $agregatTotal = FoodDonation::query()
            ->select('route', 'status')
            ->selectRaw('COUNT(*) as jumlah_donasi, COALESCE(SUM(portions), 0) as jumlah_porsi')
            ->groupBy('route', 'status')
            ->get();

        $totalDonasi = 0;
        $totalPorsi = 0;
        $porsiTersalurkan = 0;
        $porsiDidaurUlang = 0;
        $porsiKedaluwarsa = 0;

        foreach ($agregatTotal as $baris) {
            $jumlahDonasi = (int) $baris->jumlah_donasi;
            $jumlahPorsi = (int) $baris->jumlah_porsi;

            $totalDonasi += $jumlahDonasi;
            $totalPorsi += $jumlahPorsi;

            if ($baris->status === 'selesai' && $baris->route === 'distribusi') {
                $porsiTersalurkan += $jumlahPorsi;
            } elseif ($baris->status === 'selesai' && $baris->route === 'daur_ulang') {
                $porsiDidaurUlang += $jumlahPorsi;
            } elseif ($baris->status === 'kedaluwarsa') {
                $porsiKedaluwarsa += $jumlahPorsi;
            }
        }

        $porsiSelesai = $porsiTersalurkan + $porsiDidaurUlang;
        $tingkatPenyelamatan = $totalPorsi > 0
            ? round(($porsiSelesai / $totalPorsi) * 100, 1)
            : 0.0;

        $beratPerPorsi = (float) config('foodsafety.berat_kg_per_porsi', 0.4);
        $trenMingguan = $this->hitungTrenDelapanMinggu();

        return [
            // Jujur pada pembaca: ada riwayat contoh dari seeder yang ikut terhitung pada angka ini
            'ada_data_contoh' => FoodDonation::query()
                ->where('notes', 'like', FoodDonation::PENANDA_DATA_CONTOH.'%')
                ->exists(),
            'total_donasi' => $totalDonasi,
            'total_porsi' => $totalPorsi,
            'total_porsi_tersalurkan' => $porsiTersalurkan,
            'total_porsi_didaur_ulang' => $porsiDidaurUlang,
            'total_porsi_kedaluwarsa' => $porsiKedaluwarsa,
            'total_porsi_selesai' => $porsiSelesai,
            'tingkat_penyelamatan' => $tingkatPenyelamatan,
            'berat_kg_per_porsi' => $beratPerPorsi,
            'estimasi_kg_tersalurkan' => round($porsiTersalurkan * $beratPerPorsi, 2),
            'estimasi_kg_didaur_ulang' => round($porsiDidaurUlang * $beratPerPorsi, 2),
            'estimasi_kg_kedaluwarsa' => round($porsiKedaluwarsa * $beratPerPorsi, 2),
            'estimasi_kg_terselamatkan' => round($porsiSelesai * $beratPerPorsi, 2),
            'tren_mingguan' => $trenMingguan,
        ];
    }

    /**
     * Menghitung tren porsi tersalurkan, didaur ulang, dan kedaluwarsa selama 8 minggu terakhir
     * menggunakan query agregat groupBy.
     *
     * @return list<array<string, int|string>>
     */
    private function hitungTrenDelapanMinggu(): array
    {
        $sekarang = Carbon::now();
        $awalDelapanMinggu = $sekarang->copy()->startOfWeek()->subWeeks(7);
        $akhirMingguIni = $sekarang->copy()->endOfWeek();

        // Agregasi per tanggal, jalur, dan status dalam satu query groupBy (bukan loop per baris donasi)
        $agregatHarian = FoodDonation::query()
            ->whereBetween('created_at', [$awalDelapanMinggu, $akhirMingguIni])
            ->whereIn('status', ['selesai', 'kedaluwarsa'])
            ->select('route', 'status')
            ->selectRaw('DATE(created_at) as tanggal, COALESCE(SUM(portions), 0) as jumlah_porsi')
            ->groupBy('tanggal', 'route', 'status')
            ->get();

        $mingguan = [];

        for ($offset = 7; $offset >= 0; $offset--) {
            $mulai = $sekarang->copy()->startOfWeek()->subWeeks($offset);
            $akhir = $mulai->copy()->endOfWeek();
            $mulaiStr = $mulai->toDateString();
            $akhirStr = $akhir->toDateString();

            $tersalurkan = 0;
            $didaurUlang = 0;
            $kedaluwarsa = 0;

            foreach ($agregatHarian as $baris) {
                $tanggal = (string) $baris->tanggal;
                if ($tanggal < $mulaiStr || $tanggal > $akhirStr) {
                    continue;
                }

                $porsi = (int) $baris->jumlah_porsi;
                if ($baris->status === 'selesai' && $baris->route === 'distribusi') {
                    $tersalurkan += $porsi;
                } elseif ($baris->status === 'selesai' && $baris->route === 'daur_ulang') {
                    $didaurUlang += $porsi;
                } elseif ($baris->status === 'kedaluwarsa') {
                    $kedaluwarsa += $porsi;
                }
            }

            $mingguan[] = [
                'label' => $mulai->format('d/m'),
                'rentang' => $mulai->format('d/m/Y').' - '.$akhir->format('d/m/Y'),
                'tersalurkan' => $tersalurkan,
                'didaur_ulang' => $didaurUlang,
                'kedaluwarsa' => $kedaluwarsa,
            ];
        }

        return $mingguan;
    }
}
