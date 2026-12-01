<?php

namespace App\Http\Controllers;

use App\Services\DonationService;
use App\Services\FoodSafetyService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PicDashboardController extends Controller
{
    public function __construct(
        private readonly DonationService $donationService,
        private readonly FoodSafetyService $foodSafetyService
    ) {}

    /**
     * Menampilkan dashboard ringkasan donasi dan 5 donasi terbaru milik PIC sekolah.
     */
    public function index(Request $request): View
    {
        $summary = $this->donationService->ringkasanDashboardPic($request->user());

        $donasiMendesak = $summary['terbaru']
            ->where('status', 'tersedia')
            ->filter(fn ($donation): bool => $this->foodSafetyService->sisaMenitAmbil($donation) < 30)
            ->values();

        return view('dashboards.pic', [
            'user' => $request->user(),
            'summary' => $summary,
            'foodSafetyService' => $this->foodSafetyService,
            'donasiMendesak' => $donasiMendesak,
        ]);
    }
}
