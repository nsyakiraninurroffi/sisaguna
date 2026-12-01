<?php

namespace Database\Factories;

use App\Models\FoodDonation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FoodDonation>
 */
class FoodDonationFactory extends Factory
{
    /**
     * Definisi state default model FoodDonation.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $servedAt = now()->subMinutes(30);

        return [
            'pic_id' => User::factory()->pic(),
            'menu_name' => fake()->randomElement([
                'Nasi Ayam Goreng & Tumis Buncis',
                'Nasi Telur Balado & Sayur Sop',
                'Nasi Ikan Fillet & Capcay',
                'Nasi Semur Daging & Oseng Tempe',
            ]),
            'portions' => fake()->numberBetween(10, 50),
            'food_condition' => 'tersegel',
            'served_at' => $servedAt,
            'safe_until' => $servedAt->copy()->addHours(4),
            'photo_path' => null,
            'notes' => fake()->optional()->sentence(),
            'declaration_confirmed' => true,
            'route' => 'distribusi',
            'status' => 'tersedia',
        ];
    }

    /**
     * State untuk donasi yang diarahkan ke jalur daur ulang.
     */
    public function daurUlang(): static
    {
        return $this->state(function (array $attributes) {
            $servedAt = now()->subHours(6);

            return [
                'food_condition' => 'disajikan',
                'served_at' => $servedAt,
                'safe_until' => $servedAt->copy()->addHours(2),
                'route' => 'daur_ulang',
            ];
        });
    }
}
