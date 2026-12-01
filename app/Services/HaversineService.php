<?php

namespace App\Services;

class HaversineService
{
    /**
     * Jari-jari rata-rata Bumi dalam kilometer (acuan standar WGS-84).
     */
    private const EARTH_RADIUS_KM = 6371.0;

    /**
     * Menghitung jarak garis lurus (km) antara dua titik koordinat menggunakan rumus Haversine.
     */
    public function hitungJarakKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        // Konversi selisih lintang dan bujur dari derajat ke radian
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLon = deg2rad($lon2 - $lon1);

        $radLat1 = deg2rad($lat1);
        $radLat2 = deg2rad($lat2);

        // Rumus setengah tali busur (haversine): a = sin^2(Δφ/2) + cos(φ1) * cos(φ2) * sin^2(Δλ/2)
        $a = sin($deltaLat / 2) ** 2
            + cos($radLat1) * cos($radLat2) * (sin($deltaLon / 2) ** 2);

        // Batasi nilai agar tidak melebihi 1.0 akibat pembulatan floating-point
        $a = min(1.0, max(0.0, $a));

        // Sudut pusat (radian): c = 2 * atan2(sqrt(a), sqrt(1 - a))
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        // Jarak permukaan Bumi dalam kilometer: d = R * c
        return self::EARTH_RADIUS_KM * $c;
    }
}
