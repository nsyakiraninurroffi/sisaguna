# Prinsip Motion SisaGuna

Tujuannya satu: gerak terasa seperti makhluk hidup yang tenang, bukan aplikasi yang melompat-lompat.

## Aturan

1. **Tanpa overshoot dan tanpa lompatan kartun.** Semua kurva berhenti tepat di tujuan. Satu pengecualian disengaja: lensa tab bar melewati tujuan sekitar 6 persen lalu mengendap, seperti kaca yang dilepas.
2. **Pelan dan fisik.** Token di `resources/css/app.css`:
   - `--dur-instant` 120 ms, `--dur-fast` 200 ms, `--dur-base` 360 ms, `--dur-slow` 560 ms
   - `--ease-out` `cubic-bezier(0.22, 1, 0.36, 1)` dan `--ease-spring` `cubic-bezier(0.32, 0.72, 0, 1)` (meluncur lalu berhenti)
3. **Pindah halaman dengan blur dan pudar halus** (View Transitions). Lensa tab bar meluncur, header diam.
4. **Tanpa efek glitch, kilat, atau pecah warna.**
5. **Hormati pengguna.** `prefers-reduced-motion: reduce` mematikan animasi masuk, napas dan kedip maskot,
   goresan, riak air, dan hitung naik. Konten tetap tampil utuh.

## Komponen

| Efek | Berkas |
| --- | --- |
| Lensa tab bar (pegas sedikit memantul, zeta 0,66) | `resources/js/liquid-tabbar.js` |
| Animasi masuk blok konten (failsafe CSS 2,5 dtk) | `resources/js/reveal.js`, akhir `app.css` |
| Maskot Guna, gelembung, goresan | `resources/js/mascot.js`, `components/maskot.blade.php`, `maskot.css` |
| Langit pagi/siang/sore | `resources/js/sky.js`, `components/langit.blade.php` |
| Air cair (Tingkat Penyelamatan) | `resources/js/liquid.js` |
| Hitung naik, grafik interaktif, segmen, zoom kartu | `resources/js/pulse.js` |

## Prinsip pengujian

- Cek tiap layar dengan screenshot pada 390x844, 768x1024, dan 1440x900, terang dan gelap.
- Cek dengan dan tanpa `prefers-reduced-motion`.
- Bila terasa janggal tetapi sulit dijelaskan, deskripsikan rasanya ("seperti menggores kartu undian",
  "seperti makhluk hidup") dan bukan angka.

Terinspirasi dari referensi prompt onboarding burung hantu dan app kesehatan Pulse oleh Ayoub Kada
(ayoubka.com). Tidak ada karakter, aset, atau kode yang disalin.
