<?php

namespace App\Http\Middleware;

use App\Services\AuthService;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckIdleSessionTimeout
{
    /**
     * Batas waktu tidak aktif maksimal dalam detik (30 menit).
     */
    private const IDLE_TIMEOUT_SECONDS = 1800;

    public function __construct(
        private readonly AuthService $authService
    ) {}

    /**
     * Mengeluarkan pengguna secara otomatis jika tidak ada aktivitas lebih dari 30 menit.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return $next($request);
        }

        $sekarang = Carbon::now()->getTimestamp();
        $lastActivity = $request->session()->get('last_activity_at');

        // Jika selisih waktu sejak aktivitas terakhir melampaui 30 menit, hentikan sesi dengan aman
        if ($lastActivity !== null && ($sekarang - (int) $lastActivity) > self::IDLE_TIMEOUT_SECONDS) {
            $pesan = 'Sesi Anda telah berakhir karena tidak aktif lebih dari 30 menit. Silakan masuk kembali.';
            $this->authService->logout($request);

            if ($request->expectsJson()) {
                return response()->json(['message' => $pesan], 401);
            }

            return redirect()
                ->route('login')
                ->with('error', $pesan);
        }

        // Permintaan latar belakang (pembaruan langsung dan daftar donasi mitra) bukan aktivitas
        // pengguna. Browser menandai aktivitas nyata (klik, ketik, geser) lewat parameter `aktif`,
        // jadi tab yang dibiarkan terbuka tanpa disentuh tetap berakhir setelah 30 menit.
        $latarBelakang = $request->routeIs('live.token', 'mitra.donations.feed') && ! $request->boolean('aktif');

        if (! $latarBelakang) {
            $request->session()->put('last_activity_at', $sekarang);
        }

        return $next($request);
    }
}
