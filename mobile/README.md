# SisaGuna Mobile (Capacitor)

Pembungkus native untuk SisaGuna. Aplikasi memuat server Laravel di WebView, jadi aturan bisnis,
keamanan, dan tampilan Liquid Glass sama persis dengan versi web. Tersedia juga PWA (lihat README utama)
bagi yang tidak ingin memasang APK.

- appId: `id.sisaguna.app`
- Plugin: Geolocation, Camera, Haptics, SplashScreen, StatusBar

## Status verifikasi

Konfigurasi sudah diuji: `npx cap add android` berhasil membuat proyek Android dan membaca `SISAGUNA_URL`. APK belum dibangun di lingkungan pengembangan karena Android SDK
tidak tersedia di sana. Tahap bangun di bawah perlu dijalankan di komputer yang memiliki Android Studio.
Build iOS hanya bisa dilakukan di macOS dengan Xcode.

## Prasyarat

- Node.js 24 atau lebih baru (syarat Capacitor 9)
- Android: Android Studio (termasuk SDK dan JDK 21)
- iOS: macOS, Xcode, dan CocoaPods
- Server SisaGuna yang dapat dijangkau perangkat (HTTPS untuk produksi)

## Android (Windows, macOS, atau Linux)

```bash
cd mobile
npm install
set SISAGUNA_URL=https://alamat-server-anda        # PowerShell: $env:SISAGUNA_URL="https://..."
npx cap add android
npx cap sync android
npx cap open android      # buka di Android Studio lalu Build > Build APK(s)
```

Uji lokal dari emulator Android: jalankan `php artisan serve --host=0.0.0.0 --port=8000`, lalu pakai
`SISAGUNA_URL=http://10.0.2.2:8000` (10.0.2.2 adalah alamat komputer host dari emulator).

APK debug berada di `mobile/android/app/build/outputs/apk/debug/`. Taruh tautan unduhnya di `.env`
(`APP_ANDROID_APK_URL`) agar tombol di beranda aktif. Jangan commit APK, keystore, atau berkas `*.jks`.

## iOS (hanya macOS)

```bash
cd mobile
npm install
SISAGUNA_URL=https://alamat-server-anda npx cap add ios
npx cap sync ios
npx cap open ios          # atur Team dan Bundle Identifier di Xcode, lalu Run
```

## Izin yang dipakai

| Izin | Untuk apa |
|---|---|
| Kamera | Foto ompreng saat PIC mencatat donasi |
| Lokasi | Opsional, untuk membantu mengisi lokasi |
| Getar (haptics) | Umpan balik sentuh pada bar tab |

Tambahkan teks alasan izin pada `Info.plist` (iOS) sebelum rilis: `NSCameraUsageDescription` dan
`NSLocationWhenInUseUsageDescription`.

## Catatan keamanan

- Gunakan HTTPS untuk produksi. `cleartext` hanya aktif otomatis untuk alamat `http://` saat uji lokal.
- Jangan menyimpan kunci tanda tangan di repositori.
- Header keamanan server (SecurityHeaders) tetap berlaku di dalam WebView.
