<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Services\ClaimService;
use App\Services\DonationMatchingService;
use App\Services\FoodSafetyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly ClaimService $claimService,
        private readonly DonationMatchingService $matchingService,
        private readonly FoodSafetyService $foodSafetyService
    ) {}

    /**
     * Menampilkan dashboard donasi terdekat, klaim aktif, dan ringkasan klaim untuk mitra terverifikasi.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Mitra yang belum diverifikasi admin hanya boleh melihat halaman menunggu verifikasi
        if (! $user->is_verified) {
            return redirect()->route('mitra.pending');
        }

        // Peringatan dihitung dari seluruh donasi yang masih terjangkau, bukan hanya 3 yang ditampilkan
        $donasiMendesak = $this->matchingService->donasiTersediaUntukMitra($user)
            ->filter(fn ($donation): bool => $donation->is_reachable
                && $this->foodSafetyService->sisaMenitAmbil($donation) < 30)
            ->values();

        return view('dashboards.mitra', [
            'user' => $user,
            'summary' => $this->claimService->ringkasanDashboardMitra($user),
            'nearestDonations' => $this->matchingService->daftarUntukMitra($user, 3),
            'activeClaims' => $this->claimService->klaimMenunggu($user),
            'donasiMendesak' => $donasiMendesak,
            'foodSafetyService' => $this->foodSafetyService,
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
