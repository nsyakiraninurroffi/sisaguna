# Dokumentasi Arsitektur SisaGuna

**SisaGuna** mengikuti pola arsitektur berlapis (*layered architecture*) di Laravel tanpa logika bisnis di Controller maupun View.

## 1. Alur Request (Request Lifecycle)

```text
HTTP Request
  │
  ▼
1. Route (routes/web.php)
  │  Menentukan endpoint, metode HTTP, parameter route model binding, serta grup middleware.
  ▼
2. Middleware (bootstrap/app.php & app/Http/Middleware/*)
  │  - Global Web: CheckIdleSessionTimeout (logout otomatis idle > 30 menit), SecurityHeaders
  │  - Per Rute: guest / auth, role:<admin|pic|mitra>, verified.mitra, throttle:sensitive-actions
  ▼
3. FormRequest (app/Http/Requests/*)
  │  - authorize(): memanggil Policy (FoodDonationPolicy, ClaimPolicy, UserPolicy, ActivityLogPolicy)
  │  - rules() & after(): memvalidasi input, tipe MIME/dimensi gambar, dan aturan kondisional BGN
  ▼
4. Controller (app/Http/Controllers/*) — Tipis
  │  Memeriksa Gate::authorize() bila endpoint GET tidak memakai FormRequest,
  │  meneruskan input tervalidasi ke Service, lalu mengembalikan View / Redirect / StreamedResponse.
  ▼
5. Service (app/Services/*)
  │  Menjalankan seluruh logika bisnis inti, kalkulasi keamanan pangan BGN, Haversine,
  │  penguncian baris DB::transaction + lockForUpdate(), dan mencatat activity_logs.
  ▼
6. Model (app/Models/*) & Policy (app/Policies/*)
  │  Relasi Eloquent dengan $fillable ketat dan Model::preventLazyLoading() aktif
  │  di luar production untuk mencegah N+1 query.
  ▼
7. Blade View & Components (resources/views/*)
     Merender HTML responsif dengan Tailwind CSS v4, escaping {{ }}, serta interaktivitas
     vanilla JS ringan di resources/js/app.js.
```

---

## 1b. Siklus Status Donasi dan Klaim

```mermaid
stateDiagram-v2
    [*] --> tersedia: PIC mencatat (jalur ditentukan otomatis)
    tersedia --> diklaim: mitra mengklaim
    diklaim --> tersedia: mitra membatalkan klaim
    diklaim --> selesai: mitra menandai serah terima
    diklaim --> tersedia: mitra distribusi menolak (dialihkan ke daur ulang)
    diklaim --> ditolak: mitra daur ulang menolak
    tersedia --> kedaluwarsa: lewat batas pengambilan
    diklaim --> kedaluwarsa: lewat batas pengambilan
    selesai --> [*]
    ditolak --> [*]
    kedaluwarsa --> [*]
```

Catatan: penolakan oleh mitra distribusi mengalihkan donasi ke jalur `daur_ulang` (status kembali `tersedia`), sedangkan penolakan pada jalur daur ulang bersifat final (`ditolak`). Klaim yang dibatalkan atau ditolak berstatus `dibatalkan` atau `ditolak`; klaim yang donasinya kedaluwarsa dibatalkan otomatis oleh sistem.

## 2. Tanggung Jawab Tiap Service (`app/Services`)

| Service | Tanggung Jawab Utama |
|---|---|
| `AuthService` | Autentikasi berbasis session Laravel, proteksi brute force (`RateLimiter` 5 percobaan/menit per email + IP), regenerasi ID session & timestamp aktivitas awal saat login, invalidasi session & token CSRF saat logout, serta penentuan URL redirect per role. |
| `FoodSafetyService` | Mengimplementasikan aturan BGN (`config/foodsafety.php`): menghitung `safe_until` (`makanan_matang` = `cooked_at + 240 menit`; `kemasan` = akhir hari `expiry_date`), menentukan jalur (`distribusi` vs `daur_ulang`), memusatkan perhitungan batas waktu pengambilan per jalur (`batasWaktuAmbil`, `sudahLewatBatasAmbil`, `sisaMenitAmbil`), serta menyusun penjelasan alasan jalur. |
| `ImageSanitizerService` | Memproses unggahan foto donasi: melakukan re-encode gambar JPG/PNG menggunakan ekstensi GD (termasuk penyesuaian orientasi EXIF sebelum dihapus) guna membuang metadata EXIF/muatan tersembunyi, dan menyimpan ke disk `private` dengan nama acak. |
| `DonationService` | Menangani pembuatan donasi PIC secara atomik dalam `DB::transaction`, memanggil `FoodSafetyService` dan `ImageSanitizerService`, mencatat log `donasi_dibuat`, mengambil daftar donasi PIC (`with(['pic', 'claims.mitra'])->paginate(10)`), memuat detail donasi, serta menghitung ringkasan dashboard PIC. |
| `HaversineService` | Menghitung jarak garis lurus (km) antara koordinat sekolah (PIC) dan mitra menggunakan rumus Haversine dengan acuan radius Bumi WGS-84 (`6371.0` km). |
| `DonationMatchingService` | Mengambil donasi berstatus `tersedia` yang sesuai `mitra_type` dan masih dalam batas pengambilan jalurnya, eager loading `with('pic')`, menghitung jarak Haversine ke mitra, mengurutkan terdekat dulu, dan menyajikan hasil berpaginasi (`paginate(10)`). |
| `ClaimService` | Menangani siklus klaim dalam `DB::transaction` + `lockForUpdate()` untuk mencegah klaim ganda (race condition): `klaim()` (validasi status/batas waktu/jalur & simpan jarak km), `selesaikan()` (konfirmasi serah terima, ditolak jika sudah lewat batas waktu), `tolak()` (reroute otomatis `distribusi` -> `daur_ulang` atau `ditolak` final jika sudah `daur_ulang`), `batalkan()` (mitra membatalkan klaim `menunggu`; donasi kembali `tersedia` atau `kedaluwarsa` bila batas aman terlewat), riwayat klaim mitra (`paginate(10)`), dan ringkasan dashboard mitra. |
| `DonationExpiryService` | Dipanggil oleh Artisan command terjadwal `app:expire-donations` setiap menit untuk menandai donasi berstatus `tersedia` atau `diklaim` yang melewati batas waktu pengambilan sebagai `kedaluwarsa` menggunakan `chunkById(100)`, membatalkan klaim `menunggu`, dan mencatat log sistem (`user_id = null`). |
| `AdminService` | Mengelola daftar mitra (`paginate(10)`), verifikasi dan pencabutan verifikasi mitra (klaim yang belum diambil ikut dibatalkan) dalam `DB::transaction` dengan assignment `is_verified` eksplisit + log aktivitas, serta daftar log aktivitas terpaginasi (`paginate(20)`) dengan filter aksi. |
| `ImpactService` | Menghitung metrik dampak penyelamatan pangan (porsi tersalurkan, didaur ulang, kedaluwarsa, persentase penyelamatan, estimasi kg) dan tren 8 minggu menggunakan query agregat `groupBy` yang di-cache selama 60 detik (`Cache::remember`). |
| `ReportService` | Menghasilkan callback streaming CSV (`streamDownload`) dengan header BOM UTF-8 agar kompatibel dengan Microsoft Excel, filter rentang tanggal, eager loading `with(['pic', 'claims.mitra'])`, dan `chunkById(200)` agar hemat memori. |

---

## 3. Lapisan Otorisasi dan Otomasi

- **Middleware:**
  - `EnsureRole` (`role`): memastikan pengguna memiliki role sesuai endpoint, selain itu mengembalikan `403`.
  - `EnsureVerifiedMitra` (`verified.mitra`): memblokir mitra dengan `is_verified = false` mengakses fitur donasi tersedia & klaim (`403`).
  - `CheckIdleSessionTimeout`: otomatis logout dan redirect ke login apabila sesi tidak aktif lebih dari 30 menit.
  - `SecurityHeaders`: menyuntikkan header HTTP anti-clickjacking, `nosniff`, referrer policy, dan permissions policy.
  - `ProcessExpiredDonations` (`donasi.kedaluwarsa`): menutup donasi lewat batas secara malas saat ada permintaan masuk (kunci cache 15 detik), sehingga status tetap akurat walau scheduler belum berjalan.
- **Policies (`app/Policies/*`):**
  - `FoodDonationPolicy`: membatasi akses lihat detail/foto donasi (`pic` pemilik, `admin`, atau `mitra` terverifikasi untuk donasi `tersedia` sesuai jalur atau donasi yang diklaimnya), buat (`pic`), klaim (`mitra` terverifikasi), dan ekspor (`admin`).
  - `ClaimPolicy`: memastikan hanya `mitra` terverifikasi pemilik klaim yang dapat memproses `selesai` atau `tolak`.
  - `UserPolicy`: membatasi verifikasi/pencabutan verifikasi hanya oleh `admin` terhadap target user ber-role `mitra`.
  - `ActivityLogPolicy`: membatasi akses log aktivitas hanya untuk `admin`.
- **Scheduler (`routes/console.php` & `app/Console/Commands/ExpireDonations.php`):**
  - Menjalankan `app:expire-donations` setiap menit untuk memperbarui status donasi kedaluwarsa secara otomatis.


## API v1 dan autentikasi token

`routes/api.php` memetakan endpoint JSON ke controller tipis di `app/Http/Controllers/Api/V1`. Controller memanggil
Service, Policy, dan FormRequest yang sama dengan versi web, sehingga tidak ada aturan bisnis ganda.
Autentikasi memakai `AuthenticateApiToken` dan `ApiTokenService` (tabel `api_tokens`, hash SHA-256, masa berlaku
30 hari). Middleware ini dipasang sebelum route model binding agar tamu mendapat 401, bukan 404.
Rincian endpoint ada di `docs/API.md`.

## Pembaruan langsung (realtime)

Tanpa WebSocket atau library tambahan (agar jalan di `php artisan serve` satu proses), pembaruan langsung memakai
polling ringan berbasis token versi:

1. `LiveUpdateService::token()` menghitung hash dari agregat (jumlah baris dan waktu ubah terakhir per status, satu query per agregat; hitungan per status dipakai karena `MAX(updated_at)` global bisa tertahan baris bertanggal masa depan) data yang
   relevan bagi pengguna: admin melihat semua donasi, klaim, mitra, dan log; PIC hanya donasi miliknya beserta
   klaimnya; mitra hanya klaimnya sendiri, status verifikasinya, dan donasi pada jalur yang ia layani.
2. `GET /langsung` (`LiveUpdateController`, `throttle:live-updates` 40/menit) mengembalikan `{token, badge}`.
3. `resources/js/live.js` menanyakannya tiap 5 detik saat tab terlihat. Bila token berubah, halaman bermode
   `halaman` mengambil ulang URL-nya dan mengganti isi `#konten-utama`; halaman bermode `daftar` (donasi tersedia
   mitra) cukup memicu muat ulang daftarnya sendiri. Elemen berat bertanda `data-live-keep` (kanvas air) dipindahkan,
   bukan dibuat ulang. Penggantian ditunda bila pengguna sedang mengetik, dialog terbuka, atau formulir dikirim.
4. Halaman ikut serta dengan mengisi `@section('live', 'halaman')` atau `'daftar'`.

Cache ringkasan dampak dihapus otomatis tiap `FoodDonation` atau `Claim` berubah (`booted()`), sehingga dashboard
admin langsung akurat. Polling latar belakang tidak dihitung sebagai aktivitas untuk batas idle 30 menit
(lihat `docs/KEAMANAN.md`).
