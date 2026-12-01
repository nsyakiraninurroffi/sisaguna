<?php

namespace App\Http\Controllers;

use App\Models\FoodDonation;
use App\Services\DonationMatchingService;
use App\Services\FoodSafetyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MitraDonationController extends Controller
{
    public function __construct(
        private readonly DonationMatchingService $matchingService,
        private readonly FoodSafetyService $foodSafetyService
    ) {}

    /**
     * Menampilkan daftar donasi tersedia untuk mitra terverifikasi yang diurutkan terdekat.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', FoodDonation::class);

        return view('mitra.donations.index', [
            'donations' => $this->matchingService->daftarUntukMitra($request->user(), 10),
            'foodSafetyService' => $this->foodSafetyService,
        ]);
    }
}
