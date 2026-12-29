<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Models\FoodDonation;
use App\Services\DonationMatchingService;
use App\Services\FoodSafetyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DonationController extends Controller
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

        $donations = $this->matchingService
            ->daftarUntukMitra($request->user(), 10)
            ->withPath(route('mitra.donations.index'));

        return view('mitra.donations.index', [
            'donations' => $donations,
            'foodSafetyService' => $this->foodSafetyService,
            'mitraAvailableCount' => $donations->total(),
        ]);
    }

    /**
     * Mengembalikan daftar donasi terbaru beserta fragmen HTML untuk pembaruan otomatis tanpa reload.
     */
    public function feed(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', FoodDonation::class);

        $donations = $this->matchingService
            ->daftarUntukMitra($request->user(), 10)
            ->withPath(route('mitra.donations.index'));

        $html = view('mitra.donations._list', [
            'donations' => $donations,
            'foodSafetyService' => $this->foodSafetyService,
        ])->render();

        return response()->json([
            'total' => $donations->total(),
            'current_page' => $donations->currentPage(),
            'last_page' => $donations->lastPage(),
            'updated_at' => now()->toIso8601String(),
            'html' => $html,
            'items' => collect($donations->items())->map(fn (FoodDonation $donation): array => [
                'id' => $donation->id,
                'menu_name' => $donation->menu_name,
                'portions' => $donation->portions,
                'route' => $donation->route,
                'distance_km' => $donation->getAttribute('distance_km'),
                'estimated_travel_minutes' => $donation->getAttribute('estimated_travel_minutes'),
                'is_reachable' => (bool) $donation->getAttribute('is_reachable'),
                'remaining_minutes' => $this->foodSafetyService->sisaMenitAmbil($donation),
            ])->values(),
        ]);
    }
}
