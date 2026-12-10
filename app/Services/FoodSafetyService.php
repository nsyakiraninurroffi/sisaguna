<?php

namespace App\Services;

use App\Models\FoodDonation;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class FoodSafetyService
{
    /**
     * Menghitung batas waktu aman (safe_until) berdasarkan jenis item:
     * makanan_matang = cookedAt + max_menit_sejak_matang, kemasan = akhir hari expiryDate.
     */
    public function hitungBatasAman(
        string $itemType,
        CarbonInterface|string|null $cookedAt = null,
        CarbonInterface|string|null $expiryDate = null
    ): Carbon {
        if ($itemType === 'makanan_matang') {
            if ($cookedAt === null || $cookedAt === '') {
                throw new InvalidArgumentException('Jam matang (cooked_at) wajib diisi untuk makanan matang.');
            }

            $maxMenit = (int) config('foodsafety.max_menit_sejak_matang', 240);

            return $this->parseWaktu($cookedAt)->addMinutes($maxMenit);
        }

        if ($itemType === 'kemasan') {
            if ($expiryDate === null || $expiryDate === '') {
                throw new InvalidArgumentException('Tanggal kedaluwarsa (expiry_date) wajib diisi untuk produk kemasan.');
            }

            return $this->parseWaktu($expiryDate)->endOfDay();
        }

        throw new InvalidArgumentException("Jenis item tidak dikenali: {$itemType}");
    }

    /**
     * Menentukan jalur penyaluran: 'distribusi' hanya jika kondisi diizinkan dan belum lewat safe_until.
     */
    public function tentukanJalur(
        string $kondisi,
        CarbonInterface|string $safeUntil,
        ?CarbonInterface $padaWaktu = null
    ): string {
        $kondisiDiizinkan = (array) config('foodsafety.kondisi_boleh_distribusi', ['tersegel']);
        $batasAman = $this->parseWaktu($safeUntil);

        if (in_array($kondisi, $kondisiDiizinkan, true) && ! ($padaWaktu ?? Carbon::now())->greaterThan($batasAman)) {
            return 'distribusi';
        }

        return 'daur_ulang';
    }

    /**
     * Menghitung batas waktu pengambilan donasi secara terpusat berdasarkan jalur:
     * distribusi memakai safe_until, sedangkan daur_ulang memakai created_at + jendela_daur_ulang_jam.
     */
    public function batasWaktuAmbil(FoodDonation $donation): Carbon
    {
        if ($donation->route === 'daur_ulang') {
            $jendelaJam = (int) config('foodsafety.jendela_daur_ulang_jam', 24);
            $mulai = $donation->created_at ?? Carbon::now();

            return $this->parseWaktu($mulai)->addHours($jendelaJam);
        }

        return $this->parseWaktu($donation->safe_until);
    }

    /**
     * Memeriksa apakah donasi sudah melewati batas waktu pengambilan sesuai jalurnya.
     */
    public function sudahLewatBatasAmbil(FoodDonation $donation): bool
    {
        return Carbon::now()->greaterThan($this->batasWaktuAmbil($donation));
    }

    /**
     * Menghitung sisa waktu pengambilan donasi (menit) sesuai jalurnya, minimal 0.
     */
    public function sisaMenitAmbil(FoodDonation $donation): int
    {
        return $this->sisaMenit($this->batasWaktuAmbil($donation));
    }

    /**
     * Menghitung sisa waktu aman dalam menit (minimal 0 jika sudah lewat batas).
     */
    public function sisaMenit(CarbonInterface|string $safeUntil): int
    {
        $sekarang = Carbon::now();
        $batasAman = $this->parseWaktu($safeUntil);

        if ($sekarang->greaterThanOrEqualTo($batasAman)) {
            return 0;
        }

        return (int) floor($sekarang->diffInSeconds($batasAman) / 60);
    }

    /**
     * Menghitung estimasi waktu tempuh (menit, dibulatkan ke atas) berdasarkan jarak km dan kecepatan kota.
     */
    public function estimasiTempuhMenit(float $jarakKm): int
    {
        if ($jarakKm <= 0) {
            return 0;
        }

        $kecepatanKmh = max(1.0, (float) config('foodsafety.kecepatan_tempuh_kmh', 25));

        // Pembulatan toleransi floating point sebelum ceil agar nilai tepat di batas tidak naik 1 menit
        return (int) ceil(round(($jarakKm / $kecepatanKmh) * 60, 4));
    }

    /**
     * Memeriksa apakah donasi masih sempat dijangkau mitra sebelum batas waktu pengambilan habis.
     */
    public function bisaDijangkau(FoodDonation $donation, ?float $jarakKm): bool
    {
        if ($this->sudahLewatBatasAmbil($donation)) {
            return false;
        }

        if ($jarakKm === null) {
            return true;
        }

        return $this->estimasiTempuhMenit($jarakKm) <= $this->sisaMenitAmbil($donation);
    }

    /**
     * Mengembalikan teks alasan bahasa Indonesia dari hasil penetapan jalur keamanan pangan.
     */
    public function alasanJalur(
        string $kondisi,
        CarbonInterface|string $safeUntil,
        string $itemType = 'makanan_matang',
        ?CarbonInterface $padaWaktu = null
    ): string {
        $kondisiDiizinkan = (array) config('foodsafety.kondisi_boleh_distribusi', ['tersegel']);
        $batasAman = $this->parseWaktu($safeUntil);

        $kondisiBoleh = in_array($kondisi, $kondisiDiizinkan, true);
        $sudahLewat = ($padaWaktu ?? Carbon::now())->greaterThan($batasAman);

        if ($kondisiBoleh && ! $sudahLewat) {
            return $itemType === 'kemasan'
                ? 'Kemasan masih tersegel dan belum melewati tanggal kedaluwarsa'
                : 'Ompreng masih tersegel dan belum lewat 4 jam sejak matang';
        }

        if (! $kondisiBoleh && $sudahLewat) {
            $alasanKondisi = $this->alasanKondisiTidakTersegel($kondisi, $itemType);
            $alasanWaktu = $this->alasanLewatBatas($itemType);

            return "{$alasanKondisi} serta {$alasanWaktu}";
        }

        if (! $kondisiBoleh) {
            return $this->alasanKondisiTidakTersegel($kondisi, $itemType);
        }

        return $this->alasanLewatBatas($itemType);
    }

    /**
     * Alasan jalur untuk donasi yang sudah tersimpan: dinilai pada saat donasi dicatat (bukan saat halaman
     * dibuka), dan menyebut pengalihan jika jalurnya berubah karena ditolak mitra distribusi.
     */
    public function alasanJalurDonasi(FoodDonation $donation): string
    {
        $dicatat = $donation->created_at ?? Carbon::now();
        $jalurAwal = $this->tentukanJalur($donation->food_condition, $donation->safe_until, $dicatat);

        if ($donation->route === 'daur_ulang' && $jalurAwal === 'distribusi') {
            return 'Dialihkan ke daur ulang karena mitra distribusi menolak saat serah terima';
        }

        return $this->alasanJalur(
            $donation->food_condition,
            $donation->safe_until,
            $donation->item_type ?? 'makanan_matang',
            $dicatat
        );
    }

    /**
     * Menghasilkan keterangan kondisi makanan/kemasan yang tidak lagi tersegel.
     */
    private function alasanKondisiTidakTersegel(string $kondisi, string $itemType): string
    {
        if ($kondisi === 'dibuka') {
            return $itemType === 'kemasan' ? 'Kemasan sudah dibuka' : 'Ompreng sudah dibuka';
        }

        if ($kondisi === 'disajikan') {
            return 'Makanan sudah disajikan (tidak tersegel)';
        }

        return 'Kondisi tidak tersegel';
    }

    /**
     * Menghasilkan keterangan batas waktu aman yang sudah terlampaui.
     */
    private function alasanLewatBatas(string $itemType): string
    {
        if ($itemType === 'kemasan') {
            return 'Melewati tanggal kedaluwarsa';
        }

        $jamMaks = intdiv((int) config('foodsafety.max_menit_sejak_matang', 240), 60);

        return "Lewat {$jamMaks} jam sejak matang";
    }

    /**
     * Mengubah input waktu menjadi instance Carbon baru dengan timezone aplikasi.
     */
    private function parseWaktu(CarbonInterface|string $waktu): Carbon
    {
        if ($waktu instanceof CarbonInterface) {
            return Carbon::instance($waktu)->copy()->setTimezone(config('app.timezone'));
        }

        return Carbon::parse($waktu, config('app.timezone'));
    }
}
