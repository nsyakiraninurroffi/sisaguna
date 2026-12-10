<?php

namespace App\Http\Resources;

use App\Models\FoodDonation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FoodDonation */
class DonationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'menu_name' => $this->menu_name,
            'portions' => $this->portions,
            'item_type' => $this->item_type,
            'food_condition' => $this->food_condition,
            'cooked_at' => $this->cooked_at?->toIso8601String(),
            'expiry_date' => $this->expiry_date?->toDateString(),
            'safe_until' => $this->safe_until?->toIso8601String(),
            'route' => $this->route,
            'status' => $this->status,
            'notes' => $this->notes,
            'has_photo' => $this->photo_path !== null,
            'created_at' => $this->created_at?->toIso8601String(),
            'school' => $this->whenLoaded('pic', fn () => [
                'name' => $this->pic->organization_name ?? $this->pic->name,
                'address' => $this->pic->address,
            ]),
            // Hanya terisi pada daftar donasi untuk mitra (hasil pencocokan jarak)
            'distance_km' => $this->when($this->getAttribute('distance_km') !== null, fn () => $this->getAttribute('distance_km')),
            'estimated_travel_minutes' => $this->when($this->getAttribute('estimated_travel_minutes') !== null, fn () => $this->getAttribute('estimated_travel_minutes')),
            'is_reachable' => $this->when($this->getAttribute('is_reachable') !== null, fn () => (bool) $this->getAttribute('is_reachable')),
        ];
    }
}
