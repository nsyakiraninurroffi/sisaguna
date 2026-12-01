<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Claim>
 */
class ClaimFactory extends Factory
{
    /**
     * Definisi state default model Claim.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'food_donation_id' => FoodDonation::factory(),
            'mitra_id' => User::factory()->mitra()->verified(),
            'status' => 'menunggu',
            'distance_km' => fake()->randomFloat(2, 0.5, 10.0),
            'claimed_at' => now(),
            'picked_up_at' => null,
            'reject_reason' => null,
        ];
    }
}
