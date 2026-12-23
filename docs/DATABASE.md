# Dokumentasi Database SisaGuna

Dokumen ini menjelaskan skema basis data **SisaGuna**, relasi antar tabel (ERD teks), daftar indeks performa beserta alasannya, serta hasil `EXPLAIN` nyata dari MariaDB/MySQL lokal.

- **Mesin Basis Data Terverifikasi Lokal:** `10.4.32-MariaDB` (XAMPP), database `food_rescue`
- **Timezone Aplikasi:** `Asia/Jakarta`

## 1. ERD (Entitas, Kolom Kunci, dan Relasi)

```mermaid
erDiagram
    users ||--o{ food_donations : "pic_id (restrict)"
    users ||--o{ claims : "mitra_id (restrict)"
    users ||--o{ activity_logs : "user_id (null on delete)"
    users ||--o{ api_tokens : "user_id (cascade)"
    food_donations ||--o{ claims : "food_donation_id (cascade)"
    food_donations ||--o{ activity_logs : "food_donation_id (null on delete)"

    users {
        bigint id PK
        string email UK
        enum role "admin, pic, mitra"
        enum mitra_type "distribusi, daur_ulang"
        boolean is_verified
        decimal latitude
        decimal longitude
    }
    food_donations {
        bigint id PK
        bigint pic_id FK
        string menu_name
        smallint portions
        enum item_type "makanan_matang, kemasan"
        enum food_condition "tersegel, dibuka, disajikan"
        datetime safe_until
        enum route "distribusi, daur_ulang"
        enum status "tersedia, diklaim, selesai, ditolak, kedaluwarsa"
    }
    claims {
        bigint id PK
        bigint food_donation_id FK
        bigint mitra_id FK
        enum status "menunggu, selesai, ditolak, dibatalkan"
        decimal distance_km
        datetime claimed_at
        datetime picked_up_at
        string reject_reason
    }
    activity_logs {
        bigint id PK
        bigint user_id FK
        bigint food_donation_id FK
        string action
        text description
    }
    api_tokens {
        bigint id PK
        bigint user_id FK
        string name
        char token_hash UK "SHA-256"
        timestamp expires_at
    }
```

Rincian tiap tabel:

### Tabel Utama Aplikasi

1. **`users`**
   - **PK:** `id`
   - **Kolom Kunci & Unik:** `email` (`UNIQUE`), `password`, `role` (`enum: admin, pic, mitra`), `mitra_type` (`enum nullable: distribusi, daur_ulang`), `organization_name`, `phone`, `address`, `latitude` (`decimal(10,7)`), `longitude` (`decimal(10,7)`), `is_verified` (`boolean`, default `false`).
   - **Relasi:**
     - `users (1) ──< (N) food_donations` melalui `food_donations.pic_id` (`restrictOnDelete`).
     - `users (1) ──< (N) claims` melalui `claims.mitra_id` (`restrictOnDelete`).
     - `users (1) ──< (N) activity_logs` melalui `activity_logs.user_id` (`nullable`, `nullOnDelete`).

2. **`food_donations`**
   - **PK:** `id`
   - **FK:** `pic_id` -> `users.id` (`restrictOnDelete`)
   - **Kolom Kunci:** `menu_name`, `portions` (`unsignedSmallInteger`), `item_type` (`enum: makanan_matang, kemasan`), `food_condition` (`enum: tersegel, dibuka, disajikan`), `served_at`, `cooked_at` (`nullable`), `expiry_date` (`nullable`), `safe_until` (`dateTime`), `photo_path` (`nullable`), `declaration_confirmed` (`boolean`), `route` (`enum: distribusi, daur_ulang`), `status` (`enum: tersedia, diklaim, selesai, ditolak, kedaluwarsa`), `created_at`, `updated_at`.
   - **Relasi:**
     - `food_donations (N) >── (1) users` (`pic`).
     - `food_donations (1) ──< (N) claims` melalui `claims.food_donation_id` (`cascadeOnDelete`).
     - `food_donations (1) ──< (N) activity_logs` melalui `activity_logs.food_donation_id` (`nullable`, `nullOnDelete`).

3. **`claims`**
   - **PK:** `id`
   - **FK:**
     - `food_donation_id` -> `food_donations.id` (`cascadeOnDelete`)
     - `mitra_id` -> `users.id` (`restrictOnDelete`)
   - **Kolom Kunci:** `status` (`enum: menunggu, selesai, ditolak, dibatalkan`), `distance_km` (`decimal(6,2)`), `claimed_at` (`dateTime`), `picked_up_at` (`dateTime nullable`), `reject_reason` (`nullable`).

4. **`activity_logs`**
   - **PK:** `id`
   - **FK:**
     - `user_id` -> `users.id` (`nullable`, `nullOnDelete`, null untuk aksi otomatis sistem)
     - `food_donation_id` -> `food_donations.id` (`nullable`, `nullOnDelete`)
   - **Kolom Kunci:** `action` (`varchar(50)`), `description`, `created_at`.

5. **`api_tokens`**
   - **PK:** `id`
   - **FK:** `user_id` -> `users.id` (`cascadeOnDelete`)
   - **Kolom Kunci:** `name`, `token_hash` (`char(64)`, `UNIQUE`; yang disimpan hanya hash SHA-256, bukan token asli), `last_used_at`, `expires_at` (token berlaku 30 hari).
   - Seluruh token milik pengguna dihapus saat ia mengganti kata sandi.

### Tabel Infrastruktur Laravel (Session & Cache)

- **`sessions`**: `id` (PK), `user_id` (index), `ip_address`, `user_agent`, `payload`, `last_activity` (index). Dipakai `SESSION_DRIVER=database`.
- **`cache`** & **`cache_locks`**: `key` (PK), `value`, `expiration` (index). Dipakai `CACHE_STORE=database`.

---

## 2. Daftar Index dan Alasannya

Index berasal dari migration awal (`2026_11_19_*`) dan migration performa tambahan (`2026_12_01_000002_add_performance_indexes_to_tables.php`).

### Tabel `users`
- `PRIMARY (id)` — lookup primary key.
- `users_email_unique (email)` — mencegah duplikasi email dan mempercepat lookup autentikasi login.
- `users_role_is_verified_index (role, is_verified)` — filter cepat akun mitra berdasarkan status verifikasi.
- `idx_users_role_verified_name (role, is_verified, name)` — mendukung query `AdminService::daftarMitra()` (`WHERE role = 'mitra' ORDER BY is_verified, name`) tanpa sorting tambahan.

### Tabel `food_donations`
- `PRIMARY (id)` — lookup primary key, `lockForUpdate()`, dan `chunkById()`.
- `food_donations_status_safe_until_index (status, safe_until)` — mendukung filter kedaluwarsa berdasarkan status dan `safe_until`.
- `food_donations_route_status_index (route, status)` — filter cepat berdasarkan jalur dan status donasi.
- `food_donations_pic_id_index (pic_id)` — relasi foreign key ke `users.id`.
- `idx_fd_pic_created (pic_id, created_at)` — mempercepat `DonationService::daftarUntukPic()` dan 5 donasi terbaru (`WHERE pic_id = ? ORDER BY created_at DESC`).
- `idx_fd_pic_status (pic_id, status)` — mempercepat agregasi status dashboard PIC (`WHERE pic_id = ? GROUP BY status`).
- `idx_fd_status_route_safe (status, route, safe_until)` — mempercepat pencarian donasi tersedia dan pengecekan kedaluwarsa pada jalur `distribusi`.
- `idx_fd_status_route_created (status, route, created_at)` — mempercepat pencarian donasi tersedia dan pengecekan kedaluwarsa jendela 24 jam pada jalur `daur_ulang`.
- `idx_fd_created_status_route (created_at, status, route)` — mendukung rentang tanggal pada tren 8 minggu dashboard dampak (`ImpactService`) dan ekspor CSV (`ReportService`).

### Tabel `claims`
- `PRIMARY (id)` — lookup primary key & `lockForUpdate()`.
- `claims_food_donation_id_status_index (food_donation_id, status)` — mencari klaim berstatus `menunggu` saat proses expiry dan relasi `foodDonation->claims`.
- `claims_mitra_id_status_index (mitra_id, status)` — mempercepat agregasi status klaim di `ClaimService::ringkasanDashboardMitra()`.
- `idx_claims_mitra_claimed_at (mitra_id, claimed_at)` — mempercepat `ClaimService::daftarKlaimUntukMitra()` (`WHERE mitra_id = ? ORDER BY claimed_at DESC`) agar tidak memicu `Using filesort`.

### Tabel `activity_logs`
- `PRIMARY (id)` — lookup primary key.
- `activity_logs_user_id_foreign (user_id)` — relasi foreign key ke pelaku log.
- `activity_logs_food_donation_id_created_at_index (food_donation_id, created_at)` — menampilkan riwayat log kronologis per donasi pada halaman detail PIC.
- `activity_logs_action_index (action)` — filter daftar aksi unik (`daftarAksiLog()`).
- `idx_logs_created_id (created_at, id)` — pengurutan halaman `/admin/log` tanpa filter (`ORDER BY created_at DESC, id DESC`).
- `idx_logs_action_created_id (action, created_at, id)` — pengurutan halaman `/admin/log` dengan filter aksi (`WHERE action = ? ORDER BY created_at DESC, id DESC`) tanpa `Using filesort`.

---

## 3. Contoh Query Penting dan Hasil `EXPLAIN` Lokal

Seluruh `EXPLAIN` berikut dijalankan langsung terhadap MariaDB lokal (`10.4.32-MariaDB`, database `food_rescue`) setelah seeding **150** data donasi (`food_donations`), **116** klaim (`claims`), dan **409** log aktivitas (`activity_logs`).

### Query 1: Pencarian Donasi Tersedia Jalur Distribusi (`DonationMatchingService`)

```sql
EXPLAIN
SELECT *
FROM food_donations
WHERE status = 'tersedia'
  AND route = 'distribusi'
  AND safe_until >= '2026-12-01 10:00:00';
```

**Hasil `EXPLAIN`:**
- `type`: `ref`
- `possible_keys`: `food_donations_status_safe_until_index,food_donations_route_status_index,idx_fd_status_route_safe,idx_fd_status_route_created`
- `key`: `food_donations_route_status_index`
- `key_len`: `2`
- `ref`: `const,const`
- `rows`: `3`
- `Extra`: `Using index condition; Using where`

**Analisis:** Optimizer langsung menyaring ke kandidat `tersedia + distribusi` (hanya memeriksa 3 baris dari total 150 baris). Index komposit `idx_fd_status_route_safe` juga tersedia untuk melakukan range scan langsung pada `safe_until` apabila jumlah baris aktif bertambah besar.

### Query 2: Riwayat Klaim Mitra Terurut Terbaru (`ClaimService::daftarKlaimUntukMitra`)

```sql
EXPLAIN
SELECT *
FROM claims
WHERE mitra_id = 3
ORDER BY claimed_at DESC
LIMIT 10 OFFSET 0;
```

**Hasil `EXPLAIN`:**
- `type`: `ref`
- `possible_keys`: `claims_mitra_id_status_index,idx_claims_mitra_claimed_at`
- `key`: `idx_claims_mitra_claimed_at`
- `key_len`: `8`
- `ref`: `const`
- `rows`: `44`
- `Extra`: `Using where`

**Analisis:** Index baru `idx_claims_mitra_claimed_at` langsung dipilih oleh optimizer sehingga pengurutan `ORDER BY claimed_at DESC` dilakukan langsung dari struktur B-Tree tanpa `Using filesort`.

### Query 3: Log Aktivitas Admin dengan Filter Aksi (`AdminService::daftarLog`)

```sql
EXPLAIN
SELECT *
FROM activity_logs
WHERE action = 'donasi_dibuat'
ORDER BY created_at DESC, id DESC
LIMIT 20 OFFSET 0;
```

**Hasil `EXPLAIN`:**
- `type`: `ref`
- `possible_keys`: `activity_logs_action_index,idx_logs_action_created_id`
- `key`: `idx_logs_action_created_id`
- `key_len`: `202`
- `ref`: `const`
- `rows`: `150`
- `Extra`: `Using where`

**Analisis:** Optimizer memilih index baru `idx_logs_action_created_id` (mengalahkan index tunggal `activity_logs_action_index`), memfilter aksi sekaligus mengurutkan `created_at DESC, id DESC` tanpa `Using filesort`.

### Catatan Observasi Query Tambahan
- Pada query daftar donasi PIC (`WHERE pic_id = 2 ORDER BY created_at DESC LIMIT 10`), optimizer memakai `idx_fd_pic_created` (`type: range`, `Extra: Using where`, tanpa `Using filesort`).
- Pada query agregasi tren 8 minggu (`ImpactService::hitungTrenDelapanMinggu`), dengan dataset demo 150 baris yang hampir seluruhnya berada di dalam rentang 8 minggu, optimizer MariaDB memilih sequential scan (`type: ALL`, `rows: 150`) karena rasio baris cocok tinggi, dan hasilnya di-cache selama 60 detik (`Cache::remember`) untuk meminimalkan beban database.
