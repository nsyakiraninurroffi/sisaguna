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
];
