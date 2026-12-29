<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
use App\Services\DonationService;
use App\Services\FoodSafetyService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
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

        $donasiMendesak = $this->donationService->donasiMendesakPic($request->user());

        return view('dashboards.pic', [
            'user' => $request->user(),
            'summary' => $summary,
            'foodSafetyService' => $this->foodSafetyService,
            'donasiMendesak' => $donasiMendesak,
        ]);
    }
}
