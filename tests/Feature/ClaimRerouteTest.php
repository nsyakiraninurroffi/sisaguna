<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClaimRerouteTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Penolakan di jalur distribusi mengubah jalur ke daur_ulang, status tersedia, hilang dari mitra distribusi, dan muncul di mitra daur ulang.
     */
    public function test_reroute_setelah_penolakan_distribusi_hilang_dari_distribusi_dan_muncul_di_daur_ulang(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));

        $mitraDistribusi1 = User::factory()->mitra('distribusi')->verified()->create(['name' => 'Mitra Distribusi 1']);
        $mitraDistribusi2 = User::factory()->mitra('distribusi')->verified()->create(['name' => 'Mitra Distribusi 2']);
        $mitraDaurUlang = User::factory()->mitra('daur_ulang')->verified()->create(['name' => 'Mitra Daur Ulang']);

        $donasi = FoodDonation::factory()->create([
            'menu_name' => 'Nasi Ayam Reroute',
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(3),
        ]);

        // Mitra distribusi 1 mengklaim donasi lalu menolak saat serah terima
        $this->actingAs($mitraDistribusi1)
            ->post(route('mitra.donations.claim', $donasi))
            ->assertRedirect(route('mitra.claims.index'));

        $claim = Claim::query()->firstOrFail();
        $alasan = 'Segel ompreng terbuka saat perjalanan';

        $this->actingAs($mitraDistribusi1)
            ->post(route('mitra.claims.reject', $claim), [
                'reject_reason' => $alasan,
            ])
            ->assertRedirect(route('mitra.claims.index'));

        $donasi->refresh();
        $claim->refresh();

        $this->assertSame('ditolak', $claim->status);
        $this->assertSame($alasan, $claim->reject_reason);
        $this->assertSame('daur_ulang', $donasi->route);
        $this->assertSame('tersedia', $donasi->status);

        // Log mencatat perubahan jalur dan alasan penolakan
        $log = ActivityLog::query()
            ->where('food_donation_id', $donasi->id)
            ->where('action', 'serah_terima_ditolak')
            ->firstOrFail();
        $this->assertStringContainsString('distribusi ke daur_ulang', $log->description);
        $this->assertStringContainsString($alasan, $log->description);

        // Hilang dari daftar mitra distribusi lain, tetapi muncul di daftar mitra daur ulang
        $this->actingAs($mitraDistribusi2)
            ->get(route('mitra.donations.index'))
            ->assertOk()
            ->assertDontSee('Nasi Ayam Reroute');

        $this->actingAs($mitraDaurUlang)
            ->get(route('mitra.donations.index'))
            ->assertOk()
            ->assertSee('Nasi Ayam Reroute');

        // Mitra daur ulang dapat mengklaim donasi hasil reroute tersebut
        $this->actingAs($mitraDaurUlang)
            ->post(route('mitra.donations.claim', $donasi))
            ->assertRedirect(route('mitra.claims.index'));

        $this->assertSame('diklaim', $donasi->fresh()->status);
    }

    /**
     * Penolakan pada donasi yang sudah berada di jalur daur_ulang bersifat final (status donasi menjadi ditolak).
     */
    public function test_penolakan_di_jalur_daur_ulang_bersifat_final(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));

        $mitraDaurUlang1 = User::factory()->mitra('daur_ulang')->verified()->create();
        $mitraDaurUlang2 = User::factory()->mitra('daur_ulang')->verified()->create();

        $donasiDaurUlang = FoodDonation::factory()->daurUlang()->create([
            'menu_name' => 'Menu Daur Ulang Final',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(2),
        ]);

        $this->actingAs($mitraDaurUlang1)
            ->post(route('mitra.donations.claim', $donasiDaurUlang))
            ->assertRedirect(route('mitra.claims.index'));

        $claim = Claim::query()->firstOrFail();

        $this->actingAs($mitraDaurUlang1)
            ->post(route('mitra.claims.reject', $claim), [
                'reject_reason' => 'Kontaminasi plastik tidak dapat diolah',
            ])
            ->assertRedirect(route('mitra.claims.index'));

        $donasiDaurUlang->refresh();
        $this->assertSame('daur_ulang', $donasiDaurUlang->route);
        $this->assertSame('ditolak', $donasiDaurUlang->status);

        // Tidak muncul lagi di daftar mitra daur ulang lain
        $this->actingAs($mitraDaurUlang2)
            ->get(route('mitra.donations.index'))
            ->assertOk()
            ->assertDontSee('Menu Daur Ulang Final');

        $log = ActivityLog::query()
            ->where('food_donation_id', $donasiDaurUlang->id)
            ->where('action', 'serah_terima_ditolak')
            ->firstOrFail();
        $this->assertStringContainsString('Kontaminasi plastik tidak dapat diolah', $log->description);
    }
}
