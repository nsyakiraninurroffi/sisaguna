<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Claim\CancelClaimRequest;
use App\Http\Requests\Claim\CompleteClaimRequest;
use App\Http\Requests\Claim\RejectClaimRequest;
use App\Http\Requests\Claim\StoreClaimRequest;
use App\Http\Resources\ClaimResource;
use App\Models\Claim;
use App\Models\FoodDonation;
use App\Services\ClaimService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ClaimController extends Controller
{
    public function __construct(private readonly ClaimService $claimService) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Claim::class);

        return ClaimResource::collection($this->claimService->daftarKlaimUntukMitra($request->user(), 10));
    }

    public function store(StoreClaimRequest $request, FoodDonation $foodDonation): JsonResponse
    {
        $klaim = $this->claimService->klaim($request->user(), $foodDonation);

        return (new ClaimResource($klaim->load('foodDonation')))->response()->setStatusCode(201);
    }

    public function complete(CompleteClaimRequest $request, Claim $claim): ClaimResource
    {
        $klaim = $this->claimService->selesaikan($request->user(), $claim);

        return new ClaimResource($klaim->load('foodDonation'));
    }

    public function reject(RejectClaimRequest $request, Claim $claim): ClaimResource
    {
        $klaim = $this->claimService->tolak($request->user(), $claim, (string) $request->validated('reject_reason'));

        return new ClaimResource($klaim->load('foodDonation'));
    }

    public function cancel(CancelClaimRequest $request, Claim $claim): ClaimResource
    {
        $klaim = $this->claimService->batalkan($request->user(), $claim);

        return new ClaimResource($klaim->load('foodDonation'));
    }
}
