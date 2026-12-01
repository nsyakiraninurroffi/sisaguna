<?php

namespace Tests\Unit;

use App\Services\HaversineService;
use PHPUnit\Framework\TestCase;

class HaversineServiceTest extends TestCase
{
    /**
     * Menghitung jarak Haversine antara dua titik koordinat yang diketahui dengan toleransi kecil.
     */
    public function test_hitung_jarak_km_antara_dua_koordinat_diketahui(): void
    {
        $service = new HaversineService;

        // Titik yang sama menghasilkan jarak 0 km
        $this->assertEqualsWithDelta(0.0, $service->hitungJarakKm(-6.81952, 107.14085, -6.81952, 107.14085), 0.0001);

        // 1 derajat bujur di garis khatulistiwa (R = 6371 km) ≈ 111.195 km
        $jarakKhatulistiwa = $service->hitungJarakKm(0.0, 0.0, 0.0, 1.0);
        $this->assertEqualsWithDelta(111.195, $jarakKhatulistiwa, 0.05);

        // Dua titik nyata: Monas Jakarta (-6.175392, 106.827153) ke Gedung Sate Bandung (-6.902481, 107.618810) ≈ 119.2 km
        $jarakJakartaBandung = $service->hitungJarakKm(-6.175392, 106.827153, -6.902481, 107.618810);
        $this->assertEqualsWithDelta(119.2, $jarakJakartaBandung, 0.5);
    }
}
