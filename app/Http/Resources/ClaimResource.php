<?php

namespace App\Http\Resources;

use App\Models\Claim;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Claim */
class ClaimResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'distance_km' => $this->distance_km,
            'claimed_at' => $this->claimed_at?->toIso8601String(),
            'picked_up_at' => $this->picked_up_at?->toIso8601String(),
            'reject_reason' => $this->reject_reason,
            'donation' => new DonationResource($this->whenLoaded('foodDonation')),
        ];
    }
}
