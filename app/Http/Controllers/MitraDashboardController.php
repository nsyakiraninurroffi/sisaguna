<?php

namespace App\Http\Controllers;

use App\Services\ClaimService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MitraDashboardController extends Controller
{
    public function __construct(
        private readonly ClaimService $claimService
    ) {}

    /**
     * Menampilkan dashboard ringkasan klaim untuk mitra yang sudah terverifikasi.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Mitra yang belum diverifikasi admin hanya boleh melihat halaman menunggu verifikasi
        if (! $user->is_verified) {
            return redirect()->route('mitra.pending');
        }

        return view('dashboards.mitra', [
            'user' => $user,
            'summary' => $this->claimService->ringkasanDashboardMitra($user),
        ]);
    }

    /**
     * Menampilkan halaman informasi menunggu verifikasi admin untuk mitra baru.
     */
    public function pending(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Jika sudah terverifikasi, langsung arahkan ke dashboard mitra
        if ($user->is_verified) {
            return redirect()->route('mitra.dashboard');
        }

        return view('dashboards.mitra-pending', [
            'user' => $user,
        ]);
    }
}
