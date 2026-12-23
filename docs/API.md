# API v1 SisaGuna

API JSON untuk aplikasi seluler (dan klien lain). Semua aturan bisnis sama dengan versi web karena memakai
Service, Policy, dan FormRequest yang sama: batas 4 jam BGN, hanya makanan tersegel yang didistribusikan,
klaim tanpa bentrok, pengalihan saat ditolak, dan log aktivitas.

- Basis URL: `{APP_URL}/api/v1`
- Format: JSON. Kirim `Accept: application/json`.
- Autentikasi: token Bearer (`Authorization: Bearer {id}|{token}`), tanpa session dan tanpa CSRF.
- Zona waktu: waktu dikembalikan dalam ISO 8601 (zona Asia/Jakarta).

## Autentikasi dan keamanan token

Token dibuat sendiri tanpa paket tambahan (lihat catatan di bawah). Token berformat `{id}|{40 karakter acak}`.
Database hanya menyimpan hash SHA-256 token, jadi token asli tidak bisa dibaca ulang. Masa berlaku 30 hari.
Token dicabut saat logout. Login dibatasi 5 percobaan gagal per menit per kombinasi email dan IP,
ditambah batas 10 permintaan login per menit per IP. Permintaan lain dibatasi 60 per menit per pengguna.

Catatan keputusan: Laravel Sanctum tidak dipakai karena paketnya tidak dapat dipasang di lingkungan
pengembangan ini, dan aturan proyek melarang menambah pustaka tanpa izin. Perilakunya dibuat setara
(token pribadi dengan hash) dan mudah diganti ke Sanctum nanti karena hanya satu middleware (`auth.token`).

## Endpoint

| Metode | Path | Peran | Keterangan |
|---|---|---|---|
| POST | `/auth/login` | publik | Tukar email dan kata sandi dengan token |
| POST | `/auth/logout` | semua | Cabut token yang sedang dipakai |
| GET | `/auth/me` | semua | Profil pengguna |
| GET | `/donations` | pic, mitra terverifikasi | PIC: donasi miliknya. Mitra: donasi yang bisa diklaim, urut jarak terdekat |
| POST | `/donations` | pic | Catat donasi (multipart bila ada foto) |
| GET | `/donations/{id}` | pic pemilik, mitra, admin | Detail donasi |
| GET | `/donations/{id}/photo` | sesuai Policy | Foto donasi (privat) |
| POST | `/donations/{id}/claim` | mitra terverifikasi | Klaim donasi |
| GET | `/claims` | mitra terverifikasi | Riwayat klaim |
| POST | `/claims/{id}/complete` | mitra pemilik klaim | Konfirmasi serah terima selesai |
| POST | `/claims/{id}/reject` | mitra pemilik klaim | Tolak, body `reject_reason` |
| POST | `/claims/{id}/cancel` | mitra pemilik klaim | Batalkan klaim berstatus `menunggu` (tanpa body). Donasi kembali `tersedia`, atau `kedaluwarsa` bila batas aman sudah lewat |
| GET | `/admin/impact` | admin | Ringkasan dampak dan tren 8 minggu |
| GET | `/admin/mitra` | admin | Daftar mitra |
| POST | `/admin/mitra/{id}/verify` | admin | Verifikasi mitra |
| POST | `/admin/mitra/{id}/revoke` | admin | Cabut verifikasi |
| GET | `/admin/logs?action=` | admin | Log aktivitas |

Daftar berhalaman memakai struktur Laravel standar: `data`, `links`, `meta` (parameter `?page=`).

## Contoh

```bash
# Login
curl -X POST "$APP_URL/api/v1/auth/login" -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"distribusi1@foodrescue.test","password":"password","device_name":"Ponsel Dedi"}'

# Daftar donasi untuk mitra (terdekat lebih dulu)
curl "$APP_URL/api/v1/donations" -H "Accept: application/json" -H "Authorization: Bearer 12|xxxxxxxx"

# Klaim donasi
curl -X POST "$APP_URL/api/v1/donations/7/claim" -H "Accept: application/json" -H "Authorization: Bearer 12|xxxxxxxx"
```

Akun demo (hanya lingkungan lokal setelah `php artisan migrate --seed`) tercantum di README.

## Kode status

| Kode | Arti |
|---|---|
| 200, 201 | Berhasil, berhasil dibuat |
| 401 | Token hilang, salah, atau kedaluwarsa |
| 403 | Peran tidak berhak, atau mitra belum terverifikasi |
| 404 | Data tidak ada |
| 422 | Validasi gagal (`errors` berisi pesan per kolom) atau aturan bisnis ditolak (misalnya donasi sudah diklaim) |
| 429 | Terlalu banyak permintaan |

## Pengujian

`tests/Feature/ApiV1Test.php` mencakup login dan pembatasan percobaan, token palsu atau kedaluwarsa,
logout, aturan 4 jam lewat API, pembatasan peran, klaim tanpa bentrok, penolakan dan pengalihan,
serta alur admin. `SecurityHardeningTest` ikut memastikan setiap rute API selain login butuh token.
