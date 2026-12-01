<?php

namespace Tests\Unit;

use App\Models\FoodDonation;
use App\Services\ImpactService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ImpactServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Cache::flush();

        parent::tearDown();
    }

    /**
     * Menghitung total porsi per jalur/status, persen penyelamatan, estimasi kg, dan tren 8 minggu.
     */
    public function test_hitung_dampak_total_persen_estimasi_kg_dan_tren_delapan_minggu(): void
    {
        $sekarang = Carbon::create(2026, 12, 2, 10, 0, 0, 'Asia/Jakarta');
        Carbon::setTestNow($sekarang);

        // Minggu ini (offset 0): 40 porsi tersalurkan, 30 porsi didaur ulang, 10 porsi kedaluwarsa
        FoodDonation::factory()->create([
            'portions' => 40,
            'route' => 'distribusi',
            'status' => 'selesai',
            'created_at' => $sekarang->copy()->subHours(2),
        ]);
        FoodDonation::factory()->daurUlang()->create([
            'portions' => 30,
            'status' => 'selesai',
            'created_at' => $sekarang->copy()->subHours(1),
        ]);
        FoodDonation::factory()->create([
            'portions' => 10,
            'route' => 'distribusi',
            'status' => 'kedaluwarsa',
            'created_at' => $sekarang->copy()->subMinutes(30),
        ]);

        // 2 minggu lalu (offset 2): 20 porsi tersalurkan
        FoodDonation::factory()->create([
            'portions' => 20,
            'route' => 'distribusi',
            'status' => 'selesai',
            'created_at' => $sekarang->copy()->subWeeks(2),
        ]);

        // Donasi masih tersedia (belum selesai): 20 porsi
        FoodDonation::factory()->create([
            'portions' => 20,
            'route' => 'distribusi',
            'status' => 'tersedia',
            'created_at' => $sekarang->copy(),
        ]);

        // Total: 5 donasi, 120 porsi; selesai: 60 distribusi + 30 daur ulang = 90 porsi (75.0%)
        $service = app(ImpactService::class);
        $dampak = $service->ringkasanDampak();

        $this->assertSame(5, $dampak['total_donasi']);
        $this->assertSame(120, $dampak['total_porsi']);
        $this->assertSame(60, $dampak['total_porsi_tersalurkan']);
        $this->assertSame(30, $dampak['total_porsi_didaur_ulang']);
        $this->assertSame(10, $dampak['total_porsi_kedaluwarsa']);
        $this->assertSame(90, $dampak['total_porsi_selesai']);
        $this->assertSame(75.0, $dampak['tingkat_penyelamatan']);

        // Estimasi kg dengan default config 0.4 kg/porsi
        $this->assertSame(0.4, $dampak['berat_kg_per_porsi']);
        $this->assertSame(24.0, $dampak['estimasi_kg_tersalurkan']);
        $this->assertSame(12.0, $dampak['estimasi_kg_didaur_ulang']);
        $this->assertSame(4.0, $dampak['estimasi_kg_kedaluwarsa']);
        $this->assertSame(36.0, $dampak['estimasi_kg_terselamatkan']);

        // Tren 8 minggu terakhir (index 7 = minggu ini, index 5 = 2 minggu lalu)
        $tren = $dampak['tren_mingguan'];
        $this->assertCount(8, $tren);
        $this->assertSame(20, $tren[5]['tersalurkan']);
        $this->assertSame(0, $tren[5]['didaur_ulang']);
        $this->assertSame(40, $tren[7]['tersalurkan']);
        $this->assertSame(30, $tren[7]['didaur_ulang']);
        $this->assertSame(10, $tren[7]['kedaluwarsa']);

        // Pastikan hasil di-cache selama 60 detik
        $this->assertTrue(Cache::has(ImpactService::CACHE_KEY));
    }
}
