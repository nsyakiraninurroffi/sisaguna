<?php

namespace App\Http\Controllers;

use App\Services\LiveUpdateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LiveUpdateController extends Controller
{
    /**
     * Mengembalikan token versi dan jumlah donasi tersedia untuk pengguna yang sedang masuk.
     * Dipakai browser untuk pembaruan langsung tanpa memuat ulang halaman.
     */
    public function __invoke(Request $request, LiveUpdateService $liveUpdateService): JsonResponse
    {
        $pengguna = $request->user();

        return response()
            ->json([
                'token' => $liveUpdateService->token($pengguna),
                'badge' => $liveUpdateService->lencana($pengguna),
            ])
            ->header('Cache-Control', 'no-store, private');
    }
}
