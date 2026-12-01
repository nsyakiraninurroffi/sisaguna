<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\FoodDonation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * Definisi state default model ActivityLog.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'food_donation_id' => FoodDonation::factory(),
            'action' => 'donasi_dibuat',
            'description' => fake()->sentence(),
        ];
    }
}
