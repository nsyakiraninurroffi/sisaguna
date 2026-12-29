<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donation\StoreDonationRequest;
use App\Http\Resources\DonationResource;
use App\Models\FoodDonation;
use App\Services\DonationMatchingService;
use App\Services\DonationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class DonationController extends Controller
{
    public function __construct(
        private readonly DonationService $donationService,
        private readonly DonationMatchingService $matchingService
    ) {}

    /**
     * PIC melihat donasinya sendiri. Mitra terverifikasi melihat donasi yang bisa diklaim, urut jarak terdekat.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        Gate::authorize('viewAny', FoodDonation::class);

        if ($user->role === 'mitra') {
            abort_unless($user->is_verified, 403, 'Akun mitra Anda menunggu verifikasi admin untuk mengakses fitur ini.');

            return DonationResource::collection($this->matchingService->daftarUntukMitra($user, 10));
        }

        return DonationResource::collection($this->donationService->daftarUntukPic($user, 10));
    }

    public function store(StoreDonationRequest $request): JsonResponse
    {
        $donation = $this->donationService->buat($request->user(), $request->validated());

        return (new DonationResource($donation->load('pic')))
            ->additional(['message' => $this->donationService->pesanSuksesPembuatan($donation)])
            ->response()
            ->setStatusCode(201);
    }

    public function show(FoodDonation $foodDonation): DonationResource
    {
        Gate::authorize('view', $foodDonation);

        return new DonationResource($this->donationService->detail($foodDonation));
    }
}
