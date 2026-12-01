<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\FoodDonationSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PerformanceAndQueryTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Halaman daftar PIC, Mitra, dan Admin memiliki jumlah query konstan dan tidak bertambah antara 10 vs 50 baris.
     */
    public function test_jumlah_query_halaman_daftar_konstan_antara_10_dan_50_baris(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));

        $admin = User::factory()->admin()->create();
        $pic = User::factory()->pic()->create();
        $mitra = User::factory()->mitra('distribusi')->verified()->create();

        // Tahap 1: siapkan 10 baris di tiap daftar
        $this->buatDatasetHalamanDaftar($admin, $pic, $mitra, 10);
        $queryCount10 = $this->ukurQueryHalamanDaftar($admin, $pic, $mitra);

        // Tahap 2: tambah 40 baris lagi (total 50 baris)
        $this->buatDatasetHalamanDaftar($admin, $pic, $mitra, 40);
        $queryCount50 = $this->ukurQueryHalamanDaftar($admin, $pic, $mitra);

        foreach ($queryCount50 as $rute => $jumlah50) {
            $jumlah10 = $queryCount10[$rute];

            $this->assertLessThanOrEqual(
                10,
                $jumlah50,
                "Jumlah query pada rute {$rute} ({$jumlah50}) melebihi batas wajar."
            );
            $this->assertLessThanOrEqual(
                $jumlah10,
                $jumlah50,
                "Jumlah query pada rute {$rute} bertambah dari {$jumlah10} menjadi {$jumlah50} (indikasi N+1)."
            );
        }
    }

    /**
     * FoodDonationSeeder mengisi sekitar 150 donasi historis selama 8 minggu secara idempoten.
     */
    public function test_seeder_mengisi_sekitar_150_donasi_historis_secara_idempoten(): void
    {
        $this->seed(UserSeeder::class);
        $this->seed(FoodDonationSeeder::class);

        $jumlahAwal = FoodDonation::query()->count();
        $this->assertSame(150, $jumlahAwal);
        $this->assertGreaterThan(0, Claim::query()->count());
        $this->assertGreaterThan(0, ActivityLog::query()->count());

        // Jalankan ulang seeder untuk memastikan sifat idempoten
        $this->seed(FoodDonationSeeder::class);

        $this->assertSame(150, FoodDonation::query()->count());
    }

    /**
     * Menambahkan sejumlah baris contoh donasi, klaim, mitra, dan log untuk uji penskalaan query.
     */
    private function buatDatasetHalamanDaftar(User $admin, User $pic, User $mitra, int $jumlah): void
    {
        $mitraTambahan = User::factory()->mitra('distribusi')->verified()->count($jumlah)->create();

        $donasiList = FoodDonation::factory()->count($jumlah)->create([
            'pic_id' => $pic->id,
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(2),
        ]);

        foreach ($donasiList as $index => $donasi) {
            Claim::factory()->create([
                'food_donation_id' => $donasi->id,
                'mitra_id' => $mitra->id,
                'status' => 'selesai',
            ]);

            ActivityLog::factory()->create([
                'user_id' => $index % 2 === 0 ? $admin->id : $mitraTambahan[$index]->id,
                'food_donation_id' => $donasi->id,
                'action' => 'donasi_dibuat',
            ]);
        }
    }

    /**
     * Mengukur jumlah query SQL yang dieksekusi pada seluruh halaman daftar PIC, Mitra, dan Admin.
     *
     * @return array<string, int>
     */
    private function ukurQueryHalamanDaftar(User $admin, User $pic, User $mitra): array
    {
        return [
            'pic.donations.index' => $this->hitungQueryUntuk($pic, route('pic.donations.index')),
            'mitra.donations.index' => $this->hitungQueryUntuk($mitra, route('mitra.donations.index')),
            'mitra.claims.index' => $this->hitungQueryUntuk($mitra, route('mitra.claims.index')),
            'admin.mitra.index' => $this->hitungQueryUntuk($admin, route('admin.mitra.index')),
            'admin.logs.index' => $this->hitungQueryUntuk($admin, route('admin.logs.index')),
        ];
    }

    /**
     * Menghitung jumlah eksekusi query SQL pada satu request GET halaman daftar.
     */
    private function hitungQueryUntuk(User $user, string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($user)->get($url)->assertOk();

        $jumlahQuery = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $jumlahQuery;
    }
}
