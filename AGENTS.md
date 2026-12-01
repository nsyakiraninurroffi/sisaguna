# Food Rescue MBG
Aplikasi web penyaluran sisa makanan MBG sekolah. Laravel (versi terpasang) + Blade + Tailwind + MySQL. Auth session Laravel. Tanpa React. Berjalan lokal (XAMPP), tidak di-hosting.

## Role
admin, pic, mitra. Mitra punya mitra_type: distribusi atau daur_ulang.

## Aturan kode
- Alur: Route, Middleware, FormRequest, Controller (tipis), Service, Model.
- Logika inti ada di app/Services. Controller hanya memanggil Service.
- Validasi pakai FormRequest. Akses dicek di middleware dan Policy, bukan hanya di UI.
- Pakai Eloquent. Tanpa raw query. Pakai eager loading with(). Semua list pakai paginate().
- Komentar bahasa Indonesia pada logika penting. Penamaan konsisten. Format dengan Laravel Pint.
- Batas aman makanan dibaca dari config/foodsafety.php.
- Setiap perubahan status donasi dicatat ke activity_logs.
- Timezone Asia/Jakarta.

## Larangan
- Jangan tambah library baru tanpa izin.
- Jangan ubah migration yang sudah dijalankan. Buat migration baru.
- Jangan ubah konsep atau tabel di luar perintah.
