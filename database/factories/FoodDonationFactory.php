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
        $cookedAt = now()->subMinutes(30);

        return [
            'pic_id' => User::factory()->pic(),
            'menu_name' => fake()->randomElement([
                'Nasi Ayam Goreng dan Tumis Buncis',
                'Nasi Telur Balado dan Sayur Sop',
                'Nasi Ikan Kembung Goreng dan Capcay',
                'Nasi Semur Daging dan Oseng Tempe',
            ]),
            'portions' => fake()->numberBetween(10, 50),
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'served_at' => $cookedAt,
            'cooked_at' => $cookedAt,
            'expiry_date' => null,
            'safe_until' => $cookedAt->copy()->addMinutes(240),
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
            $cookedAt = now()->subHours(5);

            return [
                'item_type' => 'makanan_matang',
                'food_condition' => 'dibuka',
                'served_at' => $cookedAt,
                'cooked_at' => $cookedAt,
                'expiry_date' => null,
                'safe_until' => $cookedAt->copy()->addMinutes(240),
                'route' => 'daur_ulang',
            ];
        });
    }
}
