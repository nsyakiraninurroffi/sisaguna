<?php

namespace Database\Seeders;

use App\Models\FoodDonation;
use App\Models\User;
use App\Services\ClaimService;
use App\Services\DonationService;
use Illuminate\Database\Seeder;

class FoodDonationSeeder extends Seeder
{
    /**
     * Mengisi data donasi contoh (distribusi dan daur ulang, tersedia, diklaim, serta selesai)
     * agar halaman demo PIC dan Mitra tidak kosong.
     */
    public function run(): void
    {
        if (FoodDonation::query()->exists()) {
            return;
        }

        $pic = User::query()->where('email', 'pic@foodrescue.test')->first();
        $mitraDistribusi1 = User::query()->where('email', 'distribusi1@foodrescue.test')->first();
        $mitraDistribusi2 = User::query()->where('email', 'distribusi2@foodrescue.test')->first();
        $mitraDaurUlang = User::query()->where('email', 'daurulang@foodrescue.test')->first();

        if (! $pic || ! $mitraDistribusi1 || ! $mitraDistribusi2 || ! $mitraDaurUlang) {
            return;
        }

        $donationService = app(DonationService::class);
        $claimService = app(ClaimService::class);

        // Donasi tersedia jalur distribusi
        $donationService->buat($pic, [
            'menu_name' => 'Nasi Ayam Goreng & Tumis Buncis',
            'portions' => 40,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => now()->subMinutes(45),
            'notes' => 'Disimpan dalam ompreng tertutup di ruang UKS.',
            'declaration_confirmed' => true,
        ]);

        $donationService->buat($pic, [
            'menu_name' => 'Nasi Telur Balado & Sayur Sop',
            'portions' => 25,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => now()->subMinutes(90),
            'notes' => 'Masih hangat dan tersegel rapi.',
            'declaration_confirmed' => true,
        ]);

        $donationService->buat($pic, [
            'menu_name' => 'Susu UHT Kotak 200ml',
            'portions' => 60,
            'item_type' => 'kemasan',
            'food_condition' => 'tersegel',
            'expiry_date' => now()->addDays(3)->toDateString(),
            'notes' => 'Kardus belum dibuka.',
            'declaration_confirmed' => true,
        ]);

        // Donasi tersedia jalur daur ulang (kondisi dibuka/disajikan, masih dalam batas waktu tampil)
        $donationService->buat($pic, [
            'menu_name' => 'Nasi Ikan Fillet & Capcay',
            'portions' => 20,
            'item_type' => 'makanan_matang',
            'food_condition' => 'dibuka',
            'cooked_at' => now()->subHour(),
            'notes' => 'Ompreng sudah dibuka.',
            'declaration_confirmed' => false,
        ]);

        $donationService->buat($pic, [
            'menu_name' => 'Nasi Semur Daging & Oseng Tempe',
            'portions' => 30,
            'item_type' => 'makanan_matang',
            'food_condition' => 'disajikan',
            'cooked_at' => now()->subMinutes(75),
            'notes' => 'Sisa makanan yang sudah disajikan di meja makan siswa.',
            'declaration_confirmed' => false,
        ]);

        // Contoh donasi yang sudah melewati batas 4 jam sejak matang
        $donationService->buat($pic, [
            'menu_name' => 'Nasi Sayur Lodeh & Tahu',
            'portions' => 15,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => now()->subHours(5),
            'notes' => 'Sudah lewat 4 jam sejak matang.',
            'declaration_confirmed' => false,
        ]);

        // Donasi yang sudah diklaim (status klaim: menunggu)
        $donasiDiklaim = $donationService->buat($pic, [
            'menu_name' => 'Nasi Rendang & Daun Singkong',
            'portions' => 35,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => now()->subMinutes(50),
            'notes' => 'Siap dijemput di pos satpam sekolah.',
            'declaration_confirmed' => true,
        ]);
        $claimService->klaim($mitraDistribusi1, $donasiDiklaim);

        // Donasi distribusi yang sudah selesai serah terima
        $donasiSelesaiDistribusi = $donationService->buat($pic, [
            'menu_name' => 'Paket Buah Pisang & Roti Susu',
            'portions' => 50,
            'item_type' => 'kemasan',
            'food_condition' => 'tersegel',
            'expiry_date' => now()->addDays(2)->toDateString(),
            'notes' => 'Sudah diserahterimakan.',
            'declaration_confirmed' => true,
        ]);
        $klaimSelesaiDistribusi = $claimService->klaim($mitraDistribusi2, $donasiSelesaiDistribusi);
        $claimService->selesaikan($mitraDistribusi2, $klaimSelesaiDistribusi);

        // Donasi daur ulang yang sudah selesai serah terima
        $donasiSelesaiDaurUlang = $donationService->buat($pic, [
            'menu_name' => 'Nasi Opor Ayam (Sisa Pagi)',
            'portions' => 18,
            'item_type' => 'makanan_matang',
            'food_condition' => 'disajikan',
            'cooked_at' => now()->subMinutes(90),
            'notes' => 'Diolah menjadi pakan maggot.',
            'declaration_confirmed' => false,
        ]);
        $klaimSelesaiDaurUlang = $claimService->klaim($mitraDaurUlang, $donasiSelesaiDaurUlang);
        $claimService->selesaikan($mitraDaurUlang, $klaimSelesaiDaurUlang);
    }
}
