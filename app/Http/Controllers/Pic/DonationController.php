<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donation\StoreDonationRequest;
use App\Models\FoodDonation;
use App\Services\DonationMatchingService;
use App\Services\DonationService;
use App\Services\FoodSafetyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DonationController extends Controller
{
    public function __construct(
        private readonly DonationService $donationService,
        private readonly FoodSafetyService $foodSafetyService,
        private readonly DonationMatchingService $matchingService
    ) {}

    /**
     * Menampilkan daftar donasi milik PIC yang sedang login dengan paginasi.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', FoodDonation::class);

        return view('pic.donations.index', [
            'donations' => $this->donationService->daftarUntukPic($request->user(), 10),
            'foodSafetyService' => $this->foodSafetyService,
        ]);
    }

    /**
     * Menampilkan form input donasi makanan sisa MBG oleh PIC.
     */
    public function create(): View
    {
        Gate::authorize('create', FoodDonation::class);

        return view('pic.donations.create', [
            'maxMenitSejakMatang' => (int) config('foodsafety.max_menit_sejak_matang', 240),
            'kondisiBolehDistribusi' => (array) config('foodsafety.kondisi_boleh_distribusi', ['tersegel']),
        ]);
    }

    /**
     * Menyimpan donasi baru melalui DonationService dan menampilkan informasi jalur.
     */
    public function store(StoreDonationRequest $request): RedirectResponse
    {
        $donation = $this->donationService->buat($request->user(), $request->validated());

        return redirect()
            ->route('pic.donations.index')
            ->with('success', $this->donationService->pesanSuksesPembuatan($donation));
    }

    /**
     * Menampilkan detail satu donasi milik PIC (diperiksa lewat FoodDonationPolicy).
     */
    public function show(FoodDonation $foodDonation): View
    {
        Gate::authorize('view', $foodDonation);

        $donation = $this->donationService->detail($foodDonation);

        return view('pic.donations.show', [
            'donation' => $donation,
            'foodSafetyService' => $this->foodSafetyService,
            'nearestMitras' => $this->matchingService->mitraTerdekatUntukDonasi($donation, 3),
        ]);
    }
}
