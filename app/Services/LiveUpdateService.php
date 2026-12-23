<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Membuat "token versi" ringan per pengguna untuk pembaruan langsung (realtime).
 *
 * Browser menanyakan token ini setiap beberapa detik. Selama token sama, tidak ada yang perlu
 * dimuat ulang. Begitu token berubah, halaman mengambil ulang bagian yang relevan. Token hanya
 * memuat agregat (jumlah dan waktu ubah terakhir) dari data yang memang boleh dilihat pengguna itu,
 * jadi tidak membocorkan isi data milik peran atau pengguna lain.
 */
class LiveUpdateService
{
    public function __construct(
        private readonly DonationMatchingService $matchingService
    ) {}

    /**
     * Token versi untuk pengguna: berubah bila data yang relevan baginya berubah.
     */
    public function token(User $user): string
    {
        $bagian = match ($user->role) {
            'admin' => $this->bagianAdmin(),
            'pic' => $this->bagianPic($user),
            'mitra' => $this->bagianMitra($user),
            default => [],
        };

        return substr(md5(json_encode([$user->role, $bagian])), 0, 16);
    }

    /**
     * Jumlah donasi tersedia untuk lencana navigasi mitra terverifikasi (0 untuk peran lain).
     */
    public function lencana(User $user): int
    {
        return $this->matchingService->jumlahTersediaUntukMitra($user);
    }

    /**
     * @return array<int, mixed>
     */
    private function bagianAdmin(): array
    {
        return [
            $this->agregat(FoodDonation::query()),
            $this->agregat(Claim::query()),
            $this->agregat(User::query()->where('role', 'mitra'), 'is_verified'),
            ActivityLog::query()->max('id'),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private function bagianPic(User $pic): array
    {
        return [
            $this->agregat(FoodDonation::query()->where('pic_id', $pic->id)),
            $this->agregat(
                Claim::query()->whereIn(
                    'food_donation_id',
                    FoodDonation::query()->where('pic_id', $pic->id)->select('id')
                )
            ),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private function bagianMitra(User $mitra): array
    {
        $akun = User::query()->whereKey($mitra->id)->first(['is_verified', 'mitra_type', 'updated_at']);

        $bagian = [
            $akun?->is_verified,
            $akun?->updated_at?->toDateTimeString(),
            $this->agregat(Claim::query()->where('mitra_id', $mitra->id)),
        ];

        // Daftar donasi hanya relevan untuk mitra terverifikasi pada jalur yang ia layani
        if ($akun?->is_verified && $akun->mitra_type) {
            $bagian[] = $this->agregat(FoodDonation::query()->where('route', $akun->mitra_type));
        }

        return $bagian;
    }

    /**
     * Ringkasan agregat dalam satu query: jumlah baris dan waktu ubah terakhir per nilai kolom pengelompok.
     *
     * Hitungan per nilai (umumnya status) membuat perubahan, misalnya klaim lalu batal, tetap
     * terdeteksi walau ada baris dengan updated_at yang lebih baru atau berada di masa depan,
     * karena MAX(updated_at) global saja bisa tertahan oleh data seperti itu.
     *
     * @return array<string, array{int, string|null}>
     */
    private function agregat(Builder $query, string $kolomKelompok = 'status'): array
    {
        $baris = $query->toBase()
            ->selectRaw($kolomKelompok.' as kelompok, COUNT(*) as jumlah, MAX(updated_at) as terakhir')
            ->groupBy($kolomKelompok)
            ->orderBy($kolomKelompok)
            ->get();

        $hasil = [];
        foreach ($baris as $b) {
            $hasil[(string) $b->kelompok] = [(int) $b->jumlah, $b->terakhir];
        }

        return $hasil;
    }
}
