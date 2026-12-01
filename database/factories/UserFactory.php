<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Password default yang digunakan oleh factory saat ini.
     */
    protected static ?string $password;

    /**
     * Definisi state default model User (wilayah sekitar Cianjur).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'mitra',
            'mitra_type' => 'distribusi',
            'organization_name' => fake()->company(),
            'phone' => fake()->numerify('08##########'),
            'address' => fake()->streetAddress().', Kec. Cianjur, Kab. Cianjur, Jawa Barat',
            'latitude' => fake()->latitude(-6.85, -6.79),
            'longitude' => fake()->longitude(107.11, 107.17),
            'is_verified' => false,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Menandai alamat email belum terverifikasi.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * State untuk pengguna dengan peran admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
            'mitra_type' => null,
            'is_verified' => true,
        ]);
    }

    /**
     * State untuk pengguna dengan peran PIC sekolah.
     */
    public function pic(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'pic',
            'mitra_type' => null,
            'is_verified' => true,
        ]);
    }

    /**
     * State untuk pengguna dengan peran mitra (distribusi atau daur_ulang).
     */
    public function mitra(string $mitraType = 'distribusi'): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'mitra',
            'mitra_type' => $mitraType,
        ]);
    }

    /**
     * Menandai akun mitra sudah diverifikasi admin.
     */
    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_verified' => true,
        ]);
    }

    /**
     * Menandai akun mitra belum diverifikasi admin.
     */
    public function unverifiedMitra(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_verified' => false,
        ]);
    }
}
