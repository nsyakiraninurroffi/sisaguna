# Changelog

## Penyempurnaan final Traspac 2027 (branch `release/traspac-2027`)

### Diubah
- **Model Gemini bawaan** diganti dari `gemini-2.5-flash` (menjawab 404 pada akun yang diuji) menjadi alias `gemini-flash-lite-latest`; log galat Gemini kini mencatat status dan nama model (tanpa kunci atau isi percakapan).
- **Struktur folder dirapikan:** controller dikelompokkan per peran (`Admin/`, `Pic/`, `Mitra/`, selain `Api/V1/`) dengan nama tanpa awalan peran, FormRequest dikelompokkan per fitur (`Claim/`, `Donation/`, `Asisten/`), dan dua tes contoh bawaan Laravel dihapus. Perilaku aplikasi tidak berubah.

### Ditambahkan
- **Ompi, asisten SisaGuna (Gemini).** Maskot ompreng berwajah ramah (kedip dan goyang, mengikuti preferensi kurangi gerakan) dengan gaya bicara hangat, tombol *Tanya Ompi* di header, jendela tanya jawab untuk semua peran, dan tombol *Ringkasan dari Ompi* di dashboard admin. Nama bisa diganti lewat `ASISTEN_NAMA`.
  `GeminiClient` memakai `Http` bawaan Laravel (tanpa library baru), `AsistenService` menyusun instruksi dari `config/asisten.php`
  dan `config/foodsafety.php`, rute `POST /asisten/tanya` dan `POST /admin/asisten/ringkasan` dibatasi `throttle:asisten`.
  Hanya Gemini: tanpa `GEMINI_API_KEY` tombol disembunyikan, dan bila Gemini gagal rute menjawab 503.
  Tes: `AsistenTest` (17 kasus, memakai `Http::fake`). Keamanan: `docs/KEAMANAN.md` baris 19 dan 20.
- **Kata seret di hero beranda** (`resources/js/draggable-word.js`, komponen `<x-kata-seret>`): huruf "SisaGuna" bisa diseret, diketuk, dan disapu, lalu pulang sendiri.
  Dipindah dari komponen React ke JS biasa agar sesuai Blade. Satu dependensi baru, `matter-js` 0.20.0 (MIT), dimuat malas sebagai chunk terpisah.
  Fallback teks statis untuk *reduced motion*, hemat data, dan FPS rendah; ukuran awal dihitung di CSS sehingga tidak ada loncatan tata letak (CLS 0,002).
- **Mitra dapat membatalkan klaim** berstatus *menunggu* (web: `POST /mitra/klaim/{claim}/batal`, API: `POST /api/v1/claims/{id}/cancel`).
  Transaksi dengan `lockForUpdate`; donasi kembali `tersedia` atau `kedaluwarsa` bila batas aman terlewat; dicatat sebagai
  `klaim_dibatalkan`. Tes: `ClaimCancellationTest` (8 kasus).
- **Penanda data contoh:** `ImpactService` menambahkan `ada_data_contoh`; dashboard admin menampilkan catatan, beranda memakai
  kalimat yang jujur soal angka dari seeder.

- **Content-Security-Policy** bernonce, HSTS khusus HTTPS, dan penjaga seeder demo di production
  (`docs/KEAMANAN.md` baris 15 sampai 17).
- **Ganti kata sandi** untuk semua peran, mencabut sesi perangkat lain dan token API (`AccountPasswordTest`).
- Tautan "Kode Sumber" di footer (`config/sisaguna.php`); catatan TODO dirapikan.

- **Dokumentasi untuk juri:** tangkapan layar dan "Peta Kriteria Penilaian" di README, ERD Mermaid (termasuk tabel
  `api_tokens`) dan diagram siklus status di `docs/`.
- **CI GitHub Actions** (`.github/workflows/tes.yml`): Pint dan seluruh tes pada PHP 8.2 dan 8.3.
- `composer setup` sekali jalan (tanpa Node.js, sudah termasuk `migrate --seed`).

### Diperbaiki
- **Render awal lebih cepat.** Blok konten pertama tidak lagi disembunyikan menunggu skrip animasi, sehingga LCP beranda turun dari 2,7 dtk ke 1,0 dtk
  (skor performa Lighthouse 93 menjadi 98; login 88 menjadi 99). Nama aksesibel tautan logo kini memuat teks yang terlihat.
- **Header keamanan pada halaman 404 dan 401.** `SecurityHeaders` kini dipasang global, bukan hanya di grup web/api, sehingga respons galat
  tetap membawa CSP dan `X-Frame-Options`. Aksi verifikasi dan cabut verifikasi mitra ikut dibatasi `throttle:sensitive-actions`.
- `public/favicon.ico` yang sebelumnya kosong (0 byte) kini berisi ikon asli.
- **Pembaruan langsung terlewat saat ada baris bertanggal masa depan.** Seeder riwayat memberi `updated_at` hingga 2 jam
  setelah dibuat (bisa melewati sekarang), sehingga `MAX(updated_at)` pada token versi tertahan dan klaim/batal tidak
  terdeteksi. Seeder kini membatasi ke waktu sekarang, dan token menghitung per status (satu query per agregat) sehingga
  tidak bergantung pada `MAX(updated_at)` global. Tes regresi ditambahkan di `LiveUpdateTest`.

## Realtime, data demo segar, dan navbar kaca ringkas (branch `feat/navbar-pulse`)

### Ditambahkan
- **Pembaruan langsung lintas peran:** token versi per pengguna (`GET /langsung`), polling 5 detik saat tab terlihat,
  konten halaman diganti halus bila data berubah. Donasi baru muncul di layar mitra, klaim muncul di layar PIC dan
  admin, dan mitra yang baru diverifikasi otomatis dipindah ke dashboard. Lencana navigasi ikut diperbarui.
- Titik status "terhubung langsung" di header, dan pengumuman `aria-live` untuk pembaca layar.
- Middleware `ProcessExpiredDonations`: donasi lewat batas ditutup otomatis saat ada pengguna aktif, jadi status tetap
  akurat tanpa scheduler (scheduler tetap ada untuk server sungguhan).
- Perintah `app:demo-segarkan` (membuat ulang donasi aktif demo dari waktu sekarang, data historis tetap) dan
  `app:demo-donasi-baru` (satu donasi baru untuk memperlihatkan realtime).
- Tes: `LiveUpdateTest` dan `DemoCommandTest`.

### Diubah
- Tab bar menjadi pil kaca ringkas: hanya ikon di HP (nama tetap untuk pembaca layar), ikon tak aktif lebih redup,
  lensa kaca dengan tepi berkilau berlapis, tekan membesarkan 6 persen, dan pegas sedikit memantul. Aksi "Catat"
  untuk PIC berupa cakram putih.
- Cache ringkasan dampak dihapus otomatis saat donasi atau klaim berubah (sebelumnya baru segar setelah 60 detik).
- Polling latar belakang tidak lagi memperpanjang batas idle 30 menit, termasuk feed donasi mitra yang sebelumnya
  menjaga sesi tetap hidup tanpa batas.
- Gauge air dashboard admin menerima nilai baru tanpa dibuat ulang.

## Motion tenang, navbar baru, maskot, dan langit (branch `feat/motion-tenang`)

### Diubah
- Motion dibuat tenang dan fisik: durasi 200/360/560 ms, kurva tanpa overshoot (tidak ada pegas memantul),
  lensa tab bar kini teredam kritis dengan peregangan sangat tipis, skala tekan 1,05 (sebelumnya 1,14).
- Transisi halaman memakai blur dan pudar halus, bukan potong mendadak. Konten halaman muncul bergantian
  (naik 12 px, 560 ms) dan mati bila pengguna meminta gerakan dikurangi.
- Navbar: di desktop berupa panel kaca melayang berisi logo, navigasi, dan akun yang sejajar dengan lebar konten
  (label tab tidak terpotong lagi di layar 1024 px); di HP bilah header tipis dengan tab bar melayang di bawah.
- Header publik (beranda dan login) mengikuti gaya yang sama. Footer dibuat ringkas.
- Kolom isian 16 px di HP (Safari iOS tidak zoom otomatis), target sentuh minimal 44 px.

### Ditambahkan
- Maskot "Guna" (daun, karakter orisinal, SVG murni): bernapas, berkedip, menoleh mengikuti kursor atau jari,
  gelembung ucapan dengan titik mengetik, dan ganti pose dengan efek digores seperti kartu undian
  (jalur zigzag, serpihan daun). Menyapa di login saat email diketik, menutup mata saat kata sandi diisi.
- Panel langit pagi / siang / sore mengikuti jam perangkat, dengan matahari dan bulan bergerak di busur,
  serta tint tipis pada latar seluruh halaman. Pilihan Pagi/Siang/Sore memberi pratinjau.
- Dashboard admin: indikator air cair untuk Tingkat Penyelamatan (canvas, riak 64 kolom, gelembung, buih,
  goyang saat perangkat dimiringkan, sentuh untuk memberi riak), angka menghitung naik, grafik mingguan
  yang bisa disentuh atau dipilih lewat keyboard dengan pembacaan angka, batang tumbuh bergantian.
- Penanda segmen (pilihan tema) meluncur ke pilihan aktif.
- Kartu donasi membesar menjadi halaman detail lewat View Transitions lintas dokumen (Chromium).

### Catatan
- Terinspirasi dari dua referensi prompt (onboarding burung hantu dan app kesehatan Pulse oleh Ayoub Kada).
  Tidak ada karakter, aset, atau kode yang disalin; maskot dan simulasi air dibuat khusus untuk SisaGuna.
- Tes `UiPolishTest` diperbarui: angka menghitung naik kini menjadi fitur yang diharapkan.

## Redesign Liquid Glass (branch `feat/liquid-glass-redesign`)

### Ditambahkan
- Sistem desain Liquid Glass: token kaca thin/regular/thick, latar mesh hidup, radius konsentris.
- Mode terang dan gelap (sistem + manual, tanpa kilatan) dan pengaturan "Kaca solid".
- Liquid tab bar: lensa pegas, squash-and-stretch, press, drag, View Transitions, keyboard, haptics.
- Header kaca, sheet akun, footer dengan logo dan nama pembuat.
- Beranda baru: hero, angka dampak dari data sistem, 3 langkah, fitur, peran, keamanan pangan, unduh, FAQ, SEO.
- API JSON v1 dengan token Bearer (hash SHA-256) beserta dokumentasi dan pengujian.
- PWA: manifest, ikon, service worker yang hanya menyimpan aset statis, halaman offline, tombol pasang.
- Pembungkus Capacitor untuk Android/iOS di `mobile/`.

### Diubah
- Warna padat memakai token semantik `solid` / `on-solid` agar kontras aman di dua tema.
- Kartu isi memakai kaca tanpa blur supaya daftar panjang tetap lancar (blur hanya di panel shell).
- Halaman galat mengikuti tema sistem.

### Keputusan
- Laravel Sanctum tidak dipakai karena tidak dapat dipasang di lingkungan pengembangan dan aturan proyek
  melarang pustaka baru tanpa izin. Token API dibuat sendiri dengan perilaku setara.

### Belum diverifikasi
- APK Android belum dibangun (Android SDK tidak tersedia di lingkungan pengembangan).
- Build iOS hanya bisa di macOS.
- Skor Lighthouse belum diukur.

## Revisi final (sebelumnya)
Lihat riwayat git `92e9c7b`: perbaikan logika klaim kedaluwarsa, pembatalan klaim saat verifikasi dicabut,
penetralan CSV injection, terjemahan validasi, halaman galat, dan perbaikan tampilan.
