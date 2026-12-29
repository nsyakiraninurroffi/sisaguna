# SisaGuna

**SisaGuna** — *Sisa MBG, jadi guna.*

Aplikasi web penyaluran sisa Makanan Bergizi Gratis (MBG) sekolah berbasis Laravel, Blade, Tailwind CSS, dan MySQL/MariaDB untuk berjalan lokal pada XAMPP. SisaGuna menghubungkan PIC sekolah dengan mitra distribusi makanan layak konsumsi dan mitra daur ulang/pakan sesuai aturan keamanan pangan Badan Gizi Nasional (BGN).

---

## Tampilan Aplikasi

<p align="center">
  <img src="docs/screenshots/beranda.jpg" alt="Beranda SisaGuna dengan angka dampak" width="49%">
  <img src="docs/screenshots/admin.jpg" alt="Dashboard dampak admin" width="49%">
</p>
<p align="center">
  <img src="docs/screenshots/pic-catat.jpg" alt="Form pencatatan sisa MBG oleh PIC sekolah" width="49%">
  <img src="docs/screenshots/mitra-hp.jpg" alt="Daftar donasi tersedia untuk mitra (HP)" width="17%">
  <img src="docs/screenshots/pic-hp-gelap.jpg" alt="Dashboard PIC mode gelap (HP)" width="17%">
</p>

**Alur singkat:** PIC sekolah mencatat sisa MBG, sistem menentukan jalur aman (distribusi atau daur ulang) sesuai aturan BGN, mitra terdekat mengklaim dan menjemput, lalu admin memantau dampak. Semua layar ikut berubah langsung tanpa reload.

---

## Peta Kriteria Penilaian

Tabel ini menunjuk bukti konkret untuk setiap kriteria, supaya juri bisa langsung membuka berkasnya.

| Kriteria | Bukti di proyek |
|---|---|
| **Logika Code** | Aturan keamanan pangan terpusat di `FoodSafetyService` (`config/foodsafety.php`); klaim, tolak, batal, dan selesai berjalan dalam `DB::transaction` + `lockForUpdate()` di `ClaimService` sehingga tidak ada klaim ganda; kedaluwarsa otomatis lewat scheduler dan middleware malas; jarak Haversine di `DonationMatchingService`. Diagram status ada di `docs/ARSITEKTUR.md`. |
| **UI** | Design system Liquid Glass dengan mode terang, gelap, dan kaca solid; tab bar lensa berfisika pegas; responsif dari 320 px hingga desktop; dukungan `prefers-reduced-motion`, transparansi, dan kontras. Lihat `docs/MOTION.md`. |
| **Keamanan** | 20 ancaman dipetakan ke kode dan tes di `docs/KEAMANAN.md`: CSP bernonce, CSRF, Policy per aksi, rate limit, idle timeout, foto privat dengan sanitasi EXIF, token API ter-hash, ganti kata sandi yang mencabut sesi lain. |
| **Easy Development** | Aset sudah terkompilasi (`public/build`), jadi cukup `composer install`, `.env`, `migrate --seed`, `serve`; `php artisan app:demo-segarkan` menyegarkan data demo; `composer setup` untuk pemasangan sekali jalan dan `composer dev` untuk pengembangan. Lihat bagian Instalasi. |
| **Kreativitas** | Penyaluran surplus MBG lewat dua jalur aman, estimasi jarak dan waktu tempuh, pembaruan langsung lintas peran tanpa WebSocket, maskot Sandi interaktif, Ompi, asisten berbasis Gemini, PWA dan pembungkus Capacitor. |
| **Performa** | Indeks komposit terdokumentasi dengan `EXPLAIN` nyata (`docs/DATABASE.md`), `Model::preventLazyLoading`, agregat di-cache, polling ringan satu query per agregat, tes batas jumlah query. Lighthouse (emulasi seluler, `php artisan serve` lokal): performa 98 sampai 100, aksesibilitas 100, praktik terbaik 100, SEO 100 pada beranda, login, dan dashboard tiga peran. |
| **Pengetahuan Dasar Code** | Pola berlapis Route, Middleware, FormRequest, Controller tipis, Service, Model; komentar berbahasa Indonesia yang menjelaskan alasan, bukan sekadar apa. Lihat `docs/ARSITEKTUR.md`. |
| **Database** | 5 tabel domain dengan FK dan aksi hapus yang disengaja, ERD Mermaid, indeks beralasan, seeder 8 minggu data historis, dan factory. Lihat `docs/DATABASE.md`. |
| **Kerapihan Code** | Laravel Pint bersih, 147 tes otomatis (1.322 assertion), struktur folder konsisten, tanpa kode mati atau debug tersisa, riwayat perubahan di `CHANGELOG.md`. |

---

## Fitur Utama

- **Gerbang Keamanan Pangan Otomatis (Aturan BGN):** Menentukan jalur **Distribusi** atau **Daur Ulang** secara otomatis berdasarkan jenis makanan (`makanan_matang` maksimal 4 jam sejak matang atau `kemasan` hingga akhir hari tanggal kedaluwarsa) serta kondisi penyajian (`tersegel` wajib untuk distribusi).
- **Pencocokan Berbasis Jarak (Haversine):** Mengurutkan donasi tersedia terdekat dari sekolah ke koordinat lokasi mitra terverifikasi serta mencegah klaim ganda dengan penguncian transaksi database (`lockForUpdate`).
- **Reroute Penolakan Otomatis:** Donasi jalur distribusi yang ditolak mitra saat serah terima di lapangan otomatis dialihkan ke jalur `daur_ulang` berstatus `tersedia` agar masih dapat diambil dalam jendela daur ulang.
- **Penanganan Kedaluwarsa Terjadwal:** Scheduler Laravel setiap menit (dan, bila scheduler belum dijalankan, otomatis saat ada pengguna aktif, paling sering tiap 15 detik) memproses donasi yang melewati batas aman distribusi atau jendela pengambilan daur ulang, sekaligus membatalkan klaim yang belum dijemput.
- **Pembaruan Langsung (realtime):** Layar admin, PIC, dan mitra berubah sendiri tanpa memuat ulang halaman. Browser menanyakan token versi ringan tiap 5 detik (hanya saat tab terlihat); saat token berubah, bagian halaman yang relevan diganti dengan halus. Donasi baru muncul di layar mitra, klaim muncul di layar PIC dan admin, dan mitra baru otomatis dipindah saat diverifikasi. Tanpa WebSocket atau library tambahan, jadi tetap jalan di `php artisan serve` atau XAMPP.
- **Batal Klaim oleh Mitra:** Mitra dapat membatalkan klaim berstatus *menunggu* dari **Riwayat Klaim Saya** (dengan konfirmasi). Donasi kembali tersedia untuk mitra lain, atau otomatis *kedaluwarsa* bila batas aman sudah lewat. Aksi dicatat di log aktivitas (`klaim_dibatalkan`).
- **Ganti Kata Sandi:** Semua peran dapat mengganti kata sandi dari menu akun (kata sandi lama wajib, baru minimal 8 karakter berisi huruf dan angka). Perangkat lain dan token API lama otomatis keluar.
- **Ompi, si ompreng pintar (asisten Gemini, opsional):** Maskot ompreng berwajah ramah. Tombol "Tanya Ompi" di header membuka jendela tanya jawab untuk semua peran (aturan 4 jam BGN, cara memakai fitur sesuai peran, arti status donasi). Admin juga punya tombol **Ringkasan dari Ompi** di dashboard yang menuliskan ringkasan dampak dari angka agregat. Gemini dipanggil dari server lewat HTTP client Laravel (tanpa library tambahan) sehingga kunci tidak pernah sampai ke browser. Asisten hanya memakai Gemini: **tanpa `GEMINI_API_KEY` tombolnya disembunyikan** dan seluruh fitur lain berjalan normal; bila Gemini gagal atau kuotanya habis, pengguna melihat pesan "asisten sedang tidak tersedia".
- **Penanda Data Contoh:** Bila ada riwayat 8 minggu buatan seeder, dashboard admin dan beranda menyatakannya terang-terangan agar angka demo tidak disangka data nyata sekolah.
- **Dashboard Dampak & Ekspor CSV:** Statistik porsi tersalurkan, didaur ulang, kedaluwarsa, persentase penyelamatan, estimasi kg, grafik tren 8 minggu, manajemen verifikasi mitra, log aktivitas audit, dan ekspor laporan CSV UTF-8 BOM.
- **Tampilan Liquid Glass (terinspirasi iOS 26):** Kaca bertingkat, latar mesh hidup, mode **terang dan gelap** (ikut sistem, bisa diganti manual, tanpa kilatan), pengaturan **Kaca solid**, serta dukungan `prefers-reduced-motion`, `prefers-reduced-transparency`, dan kontras tinggi.
- **Liquid Tab Bar:** Lensa kaca meluncur dengan fisika pegas, melar saat bergerak, membesar saat ditekan, bisa digeser (drag) dengan rubber-band, transisi halaman lintas dokumen, dan navigasi keyboard.
- **Beranda Publik, PWA, dan API:** Halaman beranda dengan angka dampak, bagian unduh dan FAQ; aplikasi bisa dipasang (PWA, service worker hanya menyimpan aset statis); API JSON v1 dengan token Bearer (`docs/API.md`); pembungkus Android/iOS dengan Capacitor di `mobile/`.
- **Kata seret di beranda:** Nama "SisaGuna" di hero tersusun dari huruf fisik (Matter.js, lisensi MIT, dimuat malas setelah render pertama). Huruf bisa diseret dengan mouse, digeser dengan sentuhan, diketuk (gelombang lompat), disapu kursor, lalu pulang sendiri. Tanpa JS, saat *reduced motion*, hemat data, atau FPS rendah, kata tampil sebagai teks biasa; pembaca layar tetap mendapat teks utuh. Matter.js sudah termasuk dalam aset terkompilasi, jadi Node.js tetap tidak diperlukan.
- **Keamanan & Performa:** Header keamanan HTTP (Content-Security-Policy bernonce, `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, HSTS di HTTPS), idle session timeout 30 menit, rate limiting login dan aksi sensitif, penyajian foto lewat disk `private` + Policy + sanitasi EXIF GD, serta pencegahan N+1 (`Model::preventLazyLoading`).

---

## Tech Stack

- **Backend:** PHP 8.2+, Laravel 12 (Session Auth, Eloquent ORM, Policies, FormRequest, Artisan Scheduler)
- **Frontend:** Blade Templates, Tailwind CSS v4 (hasil build Vite `public/build` sudah disertakan, juri tidak perlu menjalankan npm), Vanilla JavaScript
- **API dan seluler:** API JSON v1 (token Bearer buatan sendiri), PWA, dan Capacitor (`mobile/`)
- **Database:** MySQL / MariaDB (XAMPP lokal)

---

## Prasyarat (Windows)

- **PHP 8.2+** dengan ekstensi aktif: `gd`, `zip`, `pdo_mysql`, `pdo_sqlite` (untuk tes), `fileinfo`, `mbstring`, `openssl`.
  Pada XAMPP, buka `C:\xampp\php\php.ini` lalu pastikan baris `extension=gd` dan `extension=zip` **tidak** diawali tanda `;`.
- **Composer**
- **XAMPP** (Apache/MySQL/MariaDB) atau MySQL Server 8+ / MariaDB 10.4+
- *(Opsional)* **Node.js & npm** — hanya diperlukan jika Anda mengubah file CSS/JS di `resources/`; aset terkompilasi di `public/build` sudah tersedia di repositori.

---

## Langkah Instalasi Lokal (Windows)

1. **Clone repositori dan masuk ke direktori proyek:**
   ```powershell
   git clone https://github.com/nsyakiraninurroffi/sisaguna.git
   cd sisaguna
   ```

2. **Pasang dependensi PHP:**
   ```powershell
   composer install
   ```

3. **Salin konfigurasi environment:**
   ```powershell
   copy .env.example .env
   ```
   Sesuaikan `DB_USERNAME` atau `DB_PASSWORD` pada `.env` jika konfigurasi MySQL/XAMPP Anda berbeda dari default (`root` tanpa password, database `food_rescue`).

4. **Generate application key:**
   ```powershell
   php artisan key:generate
   ```

5. **Buat database MySQL `food_rescue`:**
   Jalankan MySQL pada XAMPP Control Panel, lalu buat database melalui phpMyAdmin atau perintah SQL berikut:
   ```sql
   CREATE DATABASE IF NOT EXISTS food_rescue CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

6. **Jalankan migrasi dan pengisian data demo (~150 donasi historis):**
   ```powershell
   php artisan migrate --seed
   ```

7. **Buat symlink penyimpanan Laravel:**
   ```powershell
   php artisan storage:link
   ```
   *(Catatan: Foto donasi disimpan aman di disk `private` (`storage/app/private`) dan disajikan melalui rute terotorisasi; `storage:link` tetap dijalankan untuk kompatibilitas standar Laravel.)*

8. **Jalankan server pengembangan lokal:**
   ```powershell
   php artisan serve
   ```
   Buka aplikasi pada peramban di `http://127.0.0.1:8000`.

> **Penting sebelum demo:** waktu donasi contoh dibuat relatif terhadap saat seeding, sehingga habis setelah beberapa jam.
> Segarkan data demo dengan `php artisan migrate:fresh --seed` (menghapus seluruh data) sesaat sebelum presentasi.

> **Jalan pintas:** setelah database `food_rescue` dibuat (langkah 5) dan `.env` disesuaikan, perintah `composer setup` mengerjakan instal dependensi, salin `.env`, key, migrasi, dan seed sekaligus. Aset front-end sudah terkompilasi, jadi Node.js tidak diperlukan.

### Kendala yang sering muncul

| Gejala | Penyebab dan solusi |
|---|---|
| `could not find driver` | Aktifkan `extension=pdo_mysql` di `php.ini`, lalu buka ulang terminal. |
| Tampilan berantakan atau tautan salah alamat | Cara yang diuji adalah `php artisan serve` lalu buka `http://127.0.0.1:8000`. Menyajikan lewat subfolder Apache (`htdocs`) tidak diuji; bila dipakai, arahkan DocumentRoot ke folder `public`. |
| `Access denied for user` / `Unknown database` | Jalankan MySQL di XAMPP, buat database `food_rescue`, dan cocokkan `DB_USERNAME` / `DB_PASSWORD` di `.env`. |
| Halaman "Galat 500" | Ubah sementara `APP_DEBUG=true` di `.env` untuk melihat pesan galat, atau baca `storage/logs/laravel.log`. |
| Donasi tersedia kosong | Data demo sudah lewat batas waktu. Jalankan `php artisan migrate:fresh --seed`. |

---

## Menjalankan Scheduler Kedaluwarsa

Scheduler bersifat **opsional untuk demo lokal**: selama ada pengguna yang membuka aplikasi, donasi yang melewati batas ditutup otomatis (paling sering tiap 15 detik) lewat middleware `ProcessExpiredDonations`. Di server sungguhan tetap jalankan scheduler agar penutupan tidak bergantung pada lalu lintas.

Untuk memproses donasi yang melewati batas aman distribusi (`safe_until`) atau batas pengambilan daur ulang secara otomatis setiap menit, jalankan perintah berikut di **terminal terpisah**:

```powershell
php artisan schedule:work
```

Untuk menguji pemrosesan kedaluwarsa secara manual satu kali:

```powershell
php artisan app:expire-donations
```

---

## Menyegarkan Data Demo dan Menguji Realtime

Donasi demo dibuat relatif terhadap waktu `migrate --seed` dijalankan. Karena batas aman makanan matang hanya 4 jam, **segarkan data demo setiap kali akan menguji** supaya selalu ada donasi yang masih aktif:

```powershell
php artisan app:demo-segarkan
```

Perintah ini mengganti donasi aktif (beserta klaimnya) dengan set baru dari waktu sekarang. Donasi historis 8 minggu untuk grafik dashboard tidak disentuh. Tambahkan `--force` untuk melewati konfirmasi.

Untuk melihat pembaruan langsung, buka dua jendela browser (atau satu jendela biasa dan satu jendela penyamaran) dengan akun berbeda, lalu:

1. Masuk sebagai mitra distribusi dan buka **Donasi Tersedia**.
2. Di terminal, jalankan `php artisan app:demo-donasi-baru`. Dalam sekitar 5 detik donasi baru muncul di layar mitra dan lencana navigasi bertambah, tanpa reload.
3. Klaim donasi itu sebagai mitra, lalu lihat dashboard PIC dan admin berubah sendiri.

Titik hijau di pojok kanan atas header menandakan layar terhubung langsung (abu-abu bila koneksi terputus).

---

## Daftar Akun Demo Lokal

Seluruh akun demo dibuat oleh `Database\Seeders\UserSeeder` dengan koordinat sekitar Kabupaten Cianjur dan kata sandi seragam **`password`**:

| Peran / Label | Email | Role | Tipe Mitra | Status Verifikasi |
|---|---|---|---|---|
| Admin Sistem | `admin@foodrescue.test` | `admin` | `-` | Terverifikasi |
| PIC Sekolah (SDN Ibu Jenab 1) | `pic@foodrescue.test` | `pic` | `-` | Terverifikasi |
| Mitra Distribusi 1 (Yayasan Peduli Pangan) | `distribusi1@foodrescue.test` | `mitra` | `distribusi` | Terverifikasi |
| Mitra Distribusi 2 (Komunitas Berbagi) | `distribusi2@foodrescue.test` | `mitra` | `distribusi` | Terverifikasi |
| Mitra Daur Ulang 1 (Bank Kompos & Maggot) | `daurulang@foodrescue.test` | `mitra` | `daur_ulang` | Terverifikasi |
| Mitra Baru (Posyandu Melati) | `mitra.baru@foodrescue.test` | `mitra` | `distribusi` | Belum Terverifikasi |

---

## Skenario Demo 5 Menit (Langkah demi Langkah)

1. **Masuk sebagai Admin (`admin@foodrescue.test`):**
   - Lihat ringkasan porsi tersalurkan, didaur ulang, kedaluwarsa, persentase penyelamatan, serta grafik tren 8 minggu yang sudah terisi data historis.
   - Buka **Kelola Mitra**, perhatikan `mitra.baru@foodrescue.test` yang belum terverifikasi, lalu klik **Keluar**.
2. **Masuk sebagai PIC Sekolah (`pic@foodrescue.test`):**
   - Buka menu **Catat Sisa MBG**, masukkan menu baru (misal *Nasi Ayam Sehat*, `30` porsi, **Makanan Matang**, kondisi **Tersegel**, jam matang 30 menit lalu, unggah foto JPG/PNG, centang pernyataan keamanan pangan) -> simpan dan perhatikan status jalur **Distribusi** beserta hitungan mundur sisa waktu aman.
   - Uji input kedua dengan kondisi **Dibuka** atau jam matang > 4 jam lalu -> perhatikan sistem otomatis mengarahkannya ke jalur **Daur Ulang** tanpa mewajibkan centang pernyataan.
3. **Masuk sebagai Mitra Distribusi (`distribusi1@foodrescue.test`):**
   - Buka **Donasi Tersedia** (terurut paling dekat dalam km), klik **Klaim** pada donasi pertama.
   - Buka **Riwayat Klaim Saya**: tandai **Selesai** pada salah satu klaim menunggu, atau uji tombol **Tolak** dengan alasan wajib untuk melihat donasi distribusi otomatis beralih (*reroute*) ke jalur **Daur Ulang**.
4. **Masuk sebagai Mitra Daur Ulang (`daurulang@foodrescue.test`):**
   - Buka **Donasi Tersedia** untuk melihat donasi kondisi dibuka/lewat 4 jam maupun hasil reroute penolakan tampil dengan label **Batas pengambilan**.
5. **Kembali ke Admin (`admin@foodrescue.test`):**
   - Verifikasi `mitra.baru@foodrescue.test` di **Kelola Mitra**, periksa seluruh jejak aktivitas di **Log Aktivitas** (termasuk filter aksi), lalu unduh laporan CSV dari dashboard.

---

## Menjalankan Pengujian & Pengecekan Gaya Kode

```powershell
# Jalankan seluruh Unit dan Feature Test
php artisan test

# Periksa format kode Laravel Pint
php vendor/bin/pint --test
```

---

## Struktur Folder Singkat

```text
app/
├── Console/Commands/    # ExpireDonations (scheduler), DemoSegarkan dan DemoDonasiBaru (data demo)
├── Http/
│   ├── Controllers/     # Controller tipis, dikelompokkan per peran: Admin/, Pic/, Mitra/, Api/V1/
│   ├── Middleware/      # SecurityHeaders, CheckIdleSessionTimeout, ProcessExpiredDonations, EnsureRole, EnsureVerifiedMitra
│   └── Requests/        # FormRequest validasi & otorisasi Policy, dikelompokkan per fitur: Admin/, Auth/, Claim/, Donation/, Asisten/
├── Models/              # User, FoodDonation, Claim, ActivityLog
├── Policies/            # FoodDonationPolicy, ClaimPolicy, UserPolicy, ActivityLogPolicy
└── Services/            # Seluruh logika bisnis inti (Auth, FoodSafety, Claim, Matching, Impact, dll.)
config/
├── asisten.php          # Konfigurasi Gemini dan fakta aplikasi untuk asisten
└── foodsafety.php       # Konfigurasi aturan BGN dan asumsi keamanan pangan
database/
├── factories/           # Model factories untuk pengujian
├── migrations/          # Skema tabel dan indeks performa
└── seeders/             # UserSeeder dan FoodDonationSeeder (~150 data historis 8 minggu)
docs/
├── API.md               # Endpoint API JSON v1, token, dan contoh
├── ARSITEKTUR.md        # Alur arsitektur dan tanggung jawab tiap Service
├── DATABASE.md          # ERD Mermaid, daftar index, dan hasil EXPLAIN MySQL lokal
├── KEAMANAN.md          # Tabel ancaman keamanan, pencegahan, dan lokasi kode
├── MOTION.md            # Sistem gerak, token durasi, dan aksesibilitas animasi
└── screenshots/         # Tangkapan layar untuk README
resources/
├── css/                 # Design system Tailwind CSS v4
├── js/                  # Vanilla JS (hitung mundur, konfirmasi, pengaman kirim form)
└── views/               # Blade layout, halaman per role, dan komponen UI reusable
routes/
├── console.php          # Penjadwalan app:expire-donations setiap menit
├── api.php              # API JSON v1 (token Bearer)
└── web.php              # Rute web beserta middleware role & rate limit
mobile/                  # Pembungkus Capacitor Android/iOS (lihat mobile/README.md)
```

---

## Tampilan, Tema, dan Aplikasi Seluler

- **Mode terang/gelap:** ikon bulan/matahari di header, atau menu **Akun** pada bar tab (pilihan Terang, Gelap, Sistem). Pilihan tersimpan di peramban.
- **Kaca solid:** menu **Akun**, mematikan transparansi dan animasi latar bila perangkat terasa berat atau teks kurang jelas.
- **Logo:** letakkan logo di `public/brand/logo.svg` (atau `.png`, latar transparan). Bila ada, otomatis dipakai di header dan footer. Logo SisaGuna sebaiknya tetap milik sendiri: logo BGN memuat Garuda Pancasila (lambang negara) dan memakainya sebagai identitas aplikasi dapat menyiratkan aplikasi resmi pemerintah. Rujukan BGN cukup disebut sebagai teks.
- **Tautan unduh:** isi `APP_ANDROID_APK_URL`, `APP_PLAY_STORE_URL`, `APP_IOS_URL` di `.env`. Yang kosong tampil sebagai "Segera hadir".
- **Memasang sebagai aplikasi:** buka situs lewat Chrome/Edge lalu pilih "Pasang aplikasi", atau di iPhone lewat Safari: Bagikan, lalu Tambah ke Layar Utama. Service worker butuh HTTPS (atau `localhost`).
- **APK/iOS:** lihat `mobile/README.md`. Build iOS hanya bisa dilakukan di macOS.
- **Motion & maskot:** gerak dibuat tenang (tanpa memantul) dan mati otomatis bila sistem meminta gerakan dikurangi. Prinsip lengkap ada di `docs/MOTION.md`. Maskot Guna dan panel langit tampil di beranda dan login.
- **API:** lihat `docs/API.md`. Migrasi `api_tokens` ikut dijalankan oleh `php artisan migrate`.

---

## Mengaktifkan Asisten Gemini (opsional)

Ompi (nama bisa diganti lewat `ASISTEN_NAMA` di `.env`) hanya muncul bila kunci Gemini diisi; tanpa kunci aplikasi berjalan seperti biasa tanpa tombol asisten.

1. Buat kunci di [Google AI Studio](https://aistudio.google.com/apikey).
2. Isi `.env` (berkas ini tidak ikut ke repositori): `GEMINI_API_KEY=kunci_anda`. Model bisa diganti lewat `GEMINI_MODEL` (bawaan `gemini-flash-lite-latest`, alias model flash-lite terbaru; bila Google menghentikan sebuah model, log mencatat status 404 dan nama model lain bisa diisi di sini).
3. Jalankan `php artisan config:clear`, lalu muat ulang halaman.

Pertanyaan pengguna dan angka agregat dashboard dikirim ke Google saat kunci aktif; nama, email, dan data pribadi tidak pernah dikirim. Lihat `docs/KEAMANAN.md` baris 19 dan 20.

---

## Catatan Asumsi dan Keterbatasan

- **Aturan 4 Jam (`config/foodsafety.php`):** Batas maksimal konsumsi makanan matang `240` menit (`4` jam) sejak matang mengacu pada ketentuan **Badan Gizi Nasional (BGN)** yang diumumkan Kepala BGN pada **10 Agustus 2026**: makanan MBG paling lambat dikonsumsi empat jam setelah matang, wadah wajib berlabel batas waktu konsumsi, dan makanan tidak boleh dibawa pulang. Rujukan pemberitaan: [ANTARA](https://megapolitan.antaranews.com/berita/544597/bgn-resmi-berlakukan-batas-waktu-konsumsi-mbg-maksimal-4-jam-setelah-makanan-matang), [detikHealth](https://health.detik.com/berita-detikhealth/d-8613863/resmi-bgn-batasi-waktu-ideal-makan-mbg-biar-tak-berujung-keracunan). Teks peraturan resmi perlu dilampirkan instansi pengguna.
- **Syarat Kondisi `tersegel` untuk Distribusi:** ini kebijakan kehati-hatian rancangan SisaGuna (makanan yang sudah dibuka atau disajikan dialihkan ke daur ulang), bukan kutipan pasal BGN.
- **Asumsi Awal (`berat_kg_per_porsi` & `jendela_daur_ulang_jam`):** Nilai estimasi `0.4` kg per porsi untuk perhitungan dampak serta batas waktu pengambilan daur ulang `24` jam sejak donasi dicatat adalah asumsi awal aplikasi (makanan jalur daur ulang tidak dikonsumsi manusia) yang perlu disesuaikan bila ada ketetapan resmi ahli gizi/pengelola.
- **Sanitasi Upload Foto:** Penghapusan metadata EXIF bergantung pada ekstensi PHP `gd`. Jika dijalankan di server PHP tanpa `gd`, upload tetap tervalidasi MIME dan tersimpan di disk `private`, namun re-encode EXIF tidak berjalan.
