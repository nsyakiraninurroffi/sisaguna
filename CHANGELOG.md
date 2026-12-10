# Changelog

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
