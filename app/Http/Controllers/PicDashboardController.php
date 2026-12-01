<?php

namespace App\Http\Controllers;

use App\Services\DonationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PicDashboardController extends Controller
{
    public function __construct(
        private readonly DonationService $donationService
    ) {}

    /**
     * Menampilkan dashboard ringkasan donasi dan 5 donasi terbaru milik PIC sekolah.
     */
    public function index(Request $request): View
    {
        return view('dashboards.pic', [
            'user' => $request->user(),
            'summary' => $this->donationService->ringkasanDashboardPic($request->user()),
        ]);
    }
}
