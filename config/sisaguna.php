<?php

/*
|--------------------------------------------------------------------------
| Tautan unduh aplikasi SisaGuna
|--------------------------------------------------------------------------
| Diisi lewat .env. Jika kosong, bagian "Unduh" di beranda menampilkan "Segera hadir".
| Hanya tautan http(s) yang ditampilkan.
*/
return [
    // Alamat repositori kode sumber yang ditautkan di footer. Kosongkan untuk menyembunyikan tautan.
    'repositori' => env('APP_REPO_URL', 'https://github.com/nsyakiraninurroffi/sisaguna'),

    'unduh' => [
        'android_apk' => env('APP_ANDROID_APK_URL'),
        'play_store' => env('APP_PLAY_STORE_URL'),
        'ios' => env('APP_IOS_URL'),
    ],
];
