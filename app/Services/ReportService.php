<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\FoodDonation;
use Closure;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * Menghasilkan callback streaming CSV laporan donasi dengan BOM UTF-8
     * agar terbaca dengan benar di Microsoft Excel.
     */
    public function streamCsv(?string $startDate = null, ?string $endDate = null): Closure
    {
        return function () use ($startDate, $endDate): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // Tulis BOM UTF-8 agar karakter dan pemisah terbaca rapi di Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Tanggal',
                'PIC',
                'Menu',
                'Jenis Item',
                'Porsi',
                'Jalur',
                'Status',
                'Mitra',
                'Jarak (km)',
                'Jam Matang / Tanggal Kedaluwarsa',
                'Batas Aman',
            ]);

            FoodDonation::query()
                ->with(['pic', 'claims.mitra'])
                ->when($startDate !== null && $startDate !== '', function ($query) use ($startDate): void {
                    $query->whereDate('created_at', '>=', $startDate);
                })
                ->when($endDate !== null && $endDate !== '', function ($query) use ($endDate): void {
                    $query->whereDate('created_at', '<=', $endDate);
                })
                ->chunkById(200, function (Collection $donations) use ($handle): void {
                    foreach ($donations as $donation) {
                        /** @var Claim|null $klaimTerbaru */
                        $klaimTerbaru = $donation->claims->sortByDesc('id')->first();

                        $waktuItem = $donation->item_type === 'kemasan'
                            ? ($donation->expiry_date?->format('Y-m-d') ?? '-')
                            : ($donation->cooked_at?->format('Y-m-d H:i') ?? ($donation->served_at?->format('Y-m-d H:i') ?? '-'));

                        $jarakKm = $klaimTerbaru?->distance_km !== null
                            ? number_format((float) $klaimTerbaru->distance_km, 2, '.', '')
                            : '-';

                        $namaPic = $donation->pic?->organization_name ?: ($donation->pic?->name ?? '-');
                        $namaMitra = $klaimTerbaru?->mitra?->organization_name ?: ($klaimTerbaru?->mitra?->name ?? '-');

                        fputcsv($handle, [
                            $donation->created_at?->format('Y-m-d H:i') ?? '-',
                            $namaPic,
                            $donation->menu_name,
                            $donation->item_type === 'kemasan' ? 'Kemasan' : 'Makanan Matang',
                            $donation->portions,
                            $donation->route === 'daur_ulang' ? 'Daur Ulang' : 'Distribusi',
                            $donation->status,
                            $namaMitra,
                            $jarakKm,
                            $waktuItem,
                            $donation->safe_until?->format('Y-m-d H:i') ?? '-',
                        ]);
                    }
                });

            fclose($handle);
        };
    }
}
