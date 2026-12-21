<?php

namespace Tests\Feature;

use App\Models\FoodDonation;
use App\Models\User;
use App\Services\ImpactService;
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

    public function test_angka_ditandai_data_contoh_hanya_bila_riwayat_seeder_ada(): void
    {
        $impact = app(ImpactService::class);

        $this->assertFalse($impact->ringkasanDampak()['ada_data_contoh']);

        FoodDonation::factory()->create(['notes' => FoodDonation::PENANDA_DATA_CONTOH.' contoh']);

        $this->assertTrue($impact->ringkasanDampak()['ada_data_contoh']);
    }

    public function test_dashboard_admin_dan_beranda_menampilkan_catatan_data_contoh(): void
    {
        $this->seed(UserSeeder::class);
        $this->seed(FoodDonationSeeder::class);
        $admin = User::query()->where('role', 'admin')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Data contoh:', false);
        auth()->logout();
        $this->get(route('home'))->assertOk()->assertSee('bukan data nyata sekolah');
    }
}
