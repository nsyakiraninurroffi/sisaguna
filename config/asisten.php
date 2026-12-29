<?php

/*
|--------------------------------------------------------------------------
| Asisten SisaGuna (Gemini + jawaban cadangan lokal)
|--------------------------------------------------------------------------
| Kunci API Gemini diisi lewat .env dan TIDAK PERNAH dikirim ke browser maupun repositori.
| Asisten hanya memakai Gemini. Bila GEMINI_API_KEY kosong, tombol asisten disembunyikan;
| bila Gemini gagal atau kuotanya habis, pengguna menerima pesan "belum tersedia".
| Daftar 'panduan' di bawah menjadi satu-satunya sumber fakta yang dititipkan ke Gemini,
| sehingga jawaban AI tidak mengarang aturan di luar aplikasi.
*/
return [
    // Nama dan sebutan maskot asisten. Ganti di sini bila ingin nama lain; tampilan dan instruksi AI ikut berubah.
    'nama' => env('ASISTEN_NAMA', 'Ompi'),
    'sebutan' => 'si ompreng pintar',

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        // Batas waktu tunggu (detik); lewat dari ini langsung beralih ke jawaban cadangan
        'timeout' => (int) env('GEMINI_TIMEOUT', 12),
        'maks_token_jawaban' => 600,
    ],

    // Batas panjang masukan pengguna agar biaya dan penyalahgunaan terkendali
    'maks_pertanyaan' => 500,
    'maks_riwayat' => 6,
    'maks_teks_riwayat' => 800,

    // Ringkasan dampak admin disimpan sementara supaya kuota Gemini tidak terpakai berulang
    'cache_ringkasan_detik' => 600,

    /*
    | Fakta aplikasi yang dititipkan ke Gemini sebagai satu-satunya sumber jawaban.
    | 'peran' kosong berarti berlaku untuk semua peran. Placeholder: :jam, :menit, :jendela.
    */
    'panduan' => [
        [
            'judul' => 'Aturan batas aman BGN',
            'peran' => null,
            'jawaban' => 'Makanan matang hanya boleh dikonsumsi maksimal :jam jam (:menit menit) sejak matang. Kemasan dihitung sampai akhir hari tanggal kedaluwarsanya. Hanya ompreng yang masih tersegel dan belum lewat batas yang masuk jalur Distribusi.',
        ],
        [
            'judul' => 'Jalur Distribusi dan Daur Ulang',
            'peran' => null,
            'jawaban' => 'Sistem memilih jalur otomatis saat donasi dicatat. Distribusi untuk makanan yang masih layak: tersegel dan belum lewat batas aman. Daur Ulang untuk yang sudah dibuka, disajikan, atau lewat batas, dan bisa diambil dalam :jendela jam sejak dicatat. Makanan daur ulang tidak dikonsumsi manusia.',
        ],
        [
            'judul' => 'Kondisi ompreng',
            'peran' => null,
            'jawaban' => 'Ada tiga kondisi ompreng: Tersegel (belum dibuka, layak distribusi), Dibuka (segel terbuka, masuk daur ulang), dan Disajikan (sudah di meja, masuk daur ulang). Hanya kondisi Tersegel yang boleh didistribusikan.',
        ],
        [
            'judul' => 'Cara mencatat sisa MBG',
            'peran' => ['pic'],
            'jawaban' => 'Buka Catat Sisa MBG, pilih jenis (Makanan Matang atau Kemasan), isi nama menu dan jumlah porsi, lalu jam matang atau tanggal kedaluwarsa dan kondisi ompreng. Sistem menampilkan jalur dan batas aman otomatis, lalu simpan.',
        ],
        [
            'judul' => 'Memantau donasi (PIC)',
            'peran' => ['pic'],
            'jawaban' => 'Di Donasi Saya kamu bisa melihat status tiap donasi: tersedia, diklaim, selesai, ditolak, atau kedaluwarsa. Layar berubah sendiri sekitar 5 detik setelah mitra mengklaim atau menyelesaikan.',
        ],
        [
            'judul' => 'Cara mengklaim donasi',
            'peran' => ['mitra'],
            'jawaban' => 'Buka Donasi Tersedia: daftar diurutkan dari yang terdekat dan menampilkan hitung mundur batas aman serta estimasi waktu tempuh. Tekan Klaim pada donasi yang sempat dijangkau. Satu donasi hanya bisa diklaim satu mitra, dan klaim hanya untuk mitra yang sudah terverifikasi.',
        ],
        [
            'judul' => 'Serah terima, tolak, dan batal klaim',
            'peran' => ['mitra'],
            'jawaban' => 'Di Riwayat Klaim, tekan Selesai setelah serah terima berhasil. Bila makanan ternyata tidak layak, tekan Tolak dan isi alasan: donasi distribusi otomatis dialihkan ke jalur daur ulang. Klaim yang masih menunggu bisa dibatalkan, lalu donasi tersedia lagi untuk mitra lain.',
        ],
        [
            'judul' => 'Verifikasi mitra',
            'peran' => null,
            'jawaban' => 'Mitra baru harus diverifikasi admin sebelum bisa mengklaim donasi. Selama belum, mitra hanya melihat halaman Status Verifikasi. Admin memverifikasi lewat menu Kelola Mitra dan bisa mencabutnya kembali.',
        ],
        [
            'judul' => 'Dashboard dampak admin',
            'peran' => ['admin'],
            'jawaban' => 'Dashboard menampilkan porsi tersalurkan, didaur ulang, dan kedaluwarsa, tingkat penyelamatan, estimasi kilogram, serta tren 8 minggu. Angka bawaan seeder diberi label Data contoh agar tidak disangka data nyata sekolah.',
        ],
        [
            'judul' => 'Ekspor laporan dan log',
            'peran' => ['admin'],
            'jawaban' => 'Laporan bisa diekspor sebagai CSV dari dashboard admin. Log Aktivitas mencatat setiap perubahan status donasi, klaim, dan verifikasi mitra beserta pelakunya.',
        ],
        [
            'judul' => 'Pembaruan langsung',
            'peran' => null,
            'jawaban' => 'Layar memeriksa perubahan data tiap sekitar 5 detik (hanya saat tab terlihat) dan mengganti bagian yang berubah tanpa muat ulang. Titik hijau di header menandakan koneksi langsung aktif, abu-abu bila terputus.',
        ],
        [
            'judul' => 'Kedaluwarsa otomatis',
            'peran' => null,
            'jawaban' => 'Donasi yang melewati batas pengambilan ditutup otomatis berstatus Kedaluwarsa, dan klaim yang belum dijemput ikut dibatalkan. Konfirmasi serah terima setelah batas waktu juga ditolak sistem.',
        ],
        [
            'judul' => 'Akun dan kata sandi',
            'peran' => null,
            'jawaban' => 'Ganti kata sandi lewat menu Akun lalu Ganti kata sandi (kata sandi baru minimal 8 karakter berisi huruf dan angka). Setelah diganti, perangkat lain otomatis keluar. Sesi berakhir bila tidak aktif 30 menit. Mode terang atau gelap diatur di menu Akun.',
        ],
    ],

    'bantuan_pembuka' => [
        'pic' => ['Bagaimana cara mencatat sisa MBG?', 'Apa itu aturan 4 jam BGN?', 'Kapan makanan masuk jalur daur ulang?'],
        'mitra' => ['Bagaimana cara mengklaim donasi?', 'Apa bedanya jalur distribusi dan daur ulang?', 'Bagaimana kalau makanan tidak layak?'],
        'admin' => ['Bagaimana cara memverifikasi mitra?', 'Apa arti label data contoh?', 'Apa saja yang tercatat di log aktivitas?'],
    ],
];
