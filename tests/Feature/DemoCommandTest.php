<?php

namespace Tests\Feature;

use App\Models\FoodDonation;
use Database\Seeders\FoodDonationSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_segarkan_mengganti_donasi_aktif_dan_menjaga_data_historis(): void
    {
        $this->seed(UserSeeder::class);
        $this->seed(FoodDonationSeeder::class);

        $historis = FoodDonation::query()->where('notes', 'like', '[Historis 8 Minggu]%')->count();
        $this->assertGreaterThan(100, $historis);

        // Tandai satu donasi aktif lama supaya terlihat ikut diganti
        $lama = FoodDonation::query()->where('notes', 'not like', '[Historis 8 Minggu]%')->first();
        $this->assertNotNull($lama);

        $this->artisan('app:demo-segarkan', ['--force' => true])->assertSuccessful();

        $this->assertSame($historis, FoodDonation::query()->where('notes', 'like', '[Historis 8 Minggu]%')->count());
        $this->assertNull(FoodDonation::query()->find($lama->id));

        // Set baru punya donasi tersedia yang masih dalam batas aman
        $this->assertGreaterThanOrEqual(
            3,
            FoodDonation::query()->where('status', 'tersedia')->where('safe_until', '>', now())->count()
        );
    }

    public function test_donasi_baru_demo_membuat_satu_donasi_tersedia(): void
    {
        $this->seed(UserSeeder::class);

        $this->artisan('app:demo-donasi-baru')->assertSuccessful();

        $this->assertSame(1, FoodDonation::query()->count());
        $this->assertSame('tersedia', FoodDonation::query()->first()->status);
    }

    public function test_segarkan_gagal_dengan_pesan_jelas_bila_akun_demo_belum_ada(): void
    {
        $this->artisan('app:demo-segarkan', ['--force' => true])->assertFailed();
    }
}
