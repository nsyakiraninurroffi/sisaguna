<?php

namespace App\Http\Middleware;

use App\Services\DonationExpiryService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menjalankan penutupan donasi kedaluwarsa secara "malas" saat ada pengguna aktif.
 *
 * Scheduler tetap berjalan tiap menit di server produksi. Middleware ini memastikan status
 * tetap akurat meski scheduler belum dijalankan (mis. saat juri menjalankan di XAMPP), dengan
 * kunci cache agar pemrosesan paling sering sekali per jeda singkat.
 */
class ProcessExpiredDonations
{
    private const JEDA_DETIK = 15;

    public function __construct(
        private readonly DonationExpiryService $expiryService
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (Cache::add('sisaguna:kedaluwarsa-malas', true, self::JEDA_DETIK)) {
            $this->expiryService->prosesKedaluwarsa();
        }

        return $next($request);
    }
}
