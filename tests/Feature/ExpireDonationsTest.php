<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\FoodDonation;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schedule;
use Tests\TestCase;

class ExpireDonationsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Command app:expire-donations mengubah donasi tersedia lewat batas menjadi kedaluwarsa dan tidak menyentuh yang masih aman.
     */
    public function test_command_meng_expire_donasi_lewat_batas_dan_tidak_menyentuh_yang_belum_lewat(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 12, 0, 0, 'Asia/Jakarta'));

        $donasiLewat = FoodDonation::factory()->create([
            'menu_name' => 'Menu Lewat Batas',
            'status' => 'tersedia',
            'safe_until' => now()->subMinute(),
        ]);

        $donasiAman = FoodDonation::factory()->create([
            'menu_name' => 'Menu Masih Aman',
            'status' => 'tersedia',
            'safe_until' => now()->addMinutes(30),
        ]);

        $donasiTepatBatas = FoodDonation::factory()->create([
            'menu_name' => 'Menu Tepat Batas',
            'status' => 'tersedia',
            'safe_until' => now(),
        ]);

        $donasiSudahSelesai = FoodDonation::factory()->create([
            'menu_name' => 'Menu Sudah Selesai',
            'status' => 'selesai',
            'safe_until' => now()->subHours(2),
        ]);

        $this->artisan('app:expire-donations')
            ->expectsOutputToContain('1')
            ->assertExitCode(0);

        $this->assertSame('kedaluwarsa', $donasiLewat->fresh()->status);
        $this->assertSame('tersedia', $donasiAman->fresh()->status);
        $this->assertSame('tersedia', $donasiTepatBatas->fresh()->status);
        $this->assertSame('selesai', $donasiSudahSelesai->fresh()->status);

        // Log aktivitas tercatat oleh sistem (user_id null)
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => null,
            'food_donation_id' => $donasiLewat->id,
            'action' => 'donasi_kedaluwarsa',
        ]);
        $this->assertDatabaseMissing('activity_logs', [
            'food_donation_id' => $donasiAman->id,
            'action' => 'donasi_kedaluwarsa',
        ]);
    }

    /**
     * Donasi berstatus diklaim yang melewati safe_until sebelum diambil menjadi kedaluwarsa dan klaimnya dibatalkan.
     */
    public function test_command_membatalkan_klaim_menunggu_pada_donasi_diklaim_yang_lewat_batas(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 14, 0, 0, 'Asia/Jakarta'));

        $donasiDiklaimLewat = FoodDonation::factory()->create([
            'menu_name' => 'Menu Diklaim Telat Diambil',
            'status' => 'diklaim',
            'safe_until' => now()->subMinutes(10),
        ]);
        $claimMenunggu = Claim::factory()->create([
            'food_donation_id' => $donasiDiklaimLewat->id,
            'status' => 'menunggu',
            'picked_up_at' => null,
        ]);

        $donasiDiklaimAman = FoodDonation::factory()->create([
            'menu_name' => 'Menu Diklaim Masih Aman',
            'status' => 'diklaim',
            'safe_until' => now()->addMinutes(45),
        ]);
        $claimAman = Claim::factory()->create([
            'food_donation_id' => $donasiDiklaimAman->id,
            'status' => 'menunggu',
        ]);

        $this->artisan('app:expire-donations')
            ->expectsOutputToContain('1')
            ->assertExitCode(0);

        $this->assertSame('kedaluwarsa', $donasiDiklaimLewat->fresh()->status);
        $this->assertSame('dibatalkan', $claimMenunggu->fresh()->status);

        $this->assertSame('diklaim', $donasiDiklaimAman->fresh()->status);
        $this->assertSame('menunggu', $claimAman->fresh()->status);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => null,
            'food_donation_id' => $donasiDiklaimLewat->id,
            'action' => 'donasi_kedaluwarsa',
        ]);
    }

    /**
     * Perintah app:expire-donations terdaftar setiap menit di scheduler Laravel.
     */
    public function test_command_terjadwal_setiap_menit(): void
    {
        $events = collect(Schedule::events());

        $event = $events->first(
            fn ($item) => str_contains((string) $item->command, 'app:expire-donations')
        );

        $this->assertNotNull($event);
        $this->assertSame('* * * * *', $event->expression);
    }
}
