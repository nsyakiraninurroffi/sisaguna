<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Aturan Keamanan Pangan Badan Gizi Nasional (BGN)
    |--------------------------------------------------------------------------
    |
    | Sumber: Aturan Badan Gizi Nasional (BGN) yang mulai berlaku sejak
    | 10 Agustus 2026 terkait batas waktu konsumsi makanan MBG maksimal
    | 4 jam (240 menit) setelah makanan matang.
    |
    | CATATAN DOKUMENTASI: Teks resmi aturan BGN tanggal 10 Agustus 2026
    | harus dilampirkan di dokumentasi proyek sebagai acuan formal.
    |
    */

    // Batas waktu aman konsumsi makanan matang sejak jam matang (dalam menit)
    'max_menit_sejak_matang' => 240,

    // Hanya kondisi tersegel (ompreng belum dibuka) yang boleh masuk jalur distribusi
    'kondisi_boleh_distribusi' => ['tersegel'],

    // ASUMSI AWAL: batas waktu donasi daur ulang diambil mitra, dihitung dari created_at.
    // Makanan jalur daur ulang tidak dikonsumsi manusia, jadi safe_until tidak berlaku.
    'jendela_daur_ulang_jam' => 24,

    // ASUMSI AWAL: estimasi berat rata-rata per porsi (kg) untuk perhitungan dampak dan wajib diverifikasi.
    'berat_kg_per_porsi' => 0.4,

    // ASUMSI AWAL: kecepatan rata-rata kendaraan dalam kota (km/jam) untuk estimasi waktu tempuh mitra.
    'kecepatan_tempuh_kmh' => 25,
];
