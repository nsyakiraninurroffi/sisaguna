<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use App\Services\ApiTokenService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pembatalan klaim oleh mitra: donasi kembali tersedia, tercatat di log, dan aman dari penyalahgunaan.
 */
class ClaimCancellationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Membuat donasi yang sedang diklaim oleh mitra.
     *
     * @return array{0: User, 1: FoodDonation, 2: Claim}
     */
    private function siapkanKlaim(string $safeUntil = '+2 hours'): array
    {
        $mitra = User::factory()->mitra('distribusi')->verified()->create();
        $donasi = FoodDonation::factory()->create([
            'route' => 'distribusi',
            'status' => 'diklaim',
            'safe_until' => now()->modify($safeUntil),
        ]);
        $klaim = Claim::factory()->create([
            'mitra_id' => $mitra->id,
            'food_donation_id' => $donasi->id,
            'status' => 'menunggu',
        ]);

        return [$mitra, $donasi, $klaim];
    }

    public function test_pembatalan_mengembalikan_donasi_ke_daftar_dan_mencatat_log(): void
    {
        [$mitra, $donasi, $klaim] = $this->siapkanKlaim();

        $this->actingAs($mitra)
            ->post(route('mitra.claims.cancel', $klaim))
            ->assertRedirect(route('mitra.claims.index'))
            ->assertSessionHas('success');

        $this->assertSame('dibatalkan', $klaim->fresh()->status);
        $this->assertSame('tersedia', $donasi->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $mitra->id,
            'food_donation_id' => $donasi->id,
            'action' => 'klaim_dibatalkan',
        ]);
    }

    public function test_setelah_dibatalkan_mitra_lain_bisa_mengklaim_donasi_yang_sama(): void
    {
        [$mitra, $donasi, $klaim] = $this->siapkanKlaim();
        $mitraLain = User::factory()->mitra('distribusi')->verified()->create();

        $this->actingAs($mitra)->post(route('mitra.claims.cancel', $klaim))->assertRedirect();
        $this->actingAs($mitraLain)->post(route('mitra.donations.claim', $donasi))->assertRedirect(route('mitra.claims.index'));

        $this->assertSame('diklaim', $donasi->fresh()->status);
        $this->assertSame(1, Claim::query()->where('food_donation_id', $donasi->id)->where('status', 'menunggu')->count());
    }

    public function test_pembatalan_setelah_batas_aman_menandai_donasi_kedaluwarsa_bukan_tersedia(): void
    {
        [$mitra, $donasi, $klaim] = $this->siapkanKlaim('-10 minutes');

        $this->actingAs($mitra)->post(route('mitra.claims.cancel', $klaim));

        $this->assertSame('dibatalkan', $klaim->fresh()->status);
        $this->assertSame('kedaluwarsa', $donasi->fresh()->status);
    }

    public function test_mitra_tidak_bisa_membatalkan_klaim_milik_mitra_lain(): void
    {
        [, $donasi, $klaim] = $this->siapkanKlaim();
        $penyusup = User::factory()->mitra('distribusi')->verified()->create();

        $this->actingAs($penyusup)->post(route('mitra.claims.cancel', $klaim))->assertForbidden();

        $this->assertSame('menunggu', $klaim->fresh()->status);
        $this->assertSame('diklaim', $donasi->fresh()->status);
    }

    public function test_klaim_yang_sudah_selesai_atau_ditolak_tidak_bisa_dibatalkan(): void
    {
        foreach (['selesai', 'ditolak', 'dibatalkan'] as $status) {
            [$mitra, , $klaim] = $this->siapkanKlaim();
            $klaim->update(['status' => $status]);

            $this->actingAs($mitra)
                ->from(route('mitra.claims.index'))
                ->post(route('mitra.claims.cancel', $klaim))
                ->assertSessionHasErrors('claim');

            $this->assertSame($status, $klaim->fresh()->status);
        }
    }

    public function test_peran_lain_dan_tamu_tidak_bisa_membatalkan_klaim(): void
    {
        [, , $klaim] = $this->siapkanKlaim();
        $pic = User::factory()->pic()->create();

        $this->post(route('mitra.claims.cancel', $klaim))->assertRedirect(route('login'));
        $this->actingAs($pic)->post(route('mitra.claims.cancel', $klaim))->assertForbidden();
    }

    public function test_halaman_riwayat_klaim_menampilkan_tombol_batalkan_untuk_klaim_menunggu(): void
    {
        [$mitra] = $this->siapkanKlaim();

        $this->actingAs($mitra)
            ->get(route('mitra.claims.index'))
            ->assertOk()
            ->assertSee('Batalkan Klaim');
    }

    public function test_api_membatalkan_klaim_dengan_token_mitra(): void
    {
        [$mitra, $donasi, $klaim] = $this->siapkanKlaim();
        $token = app(ApiTokenService::class)->terbitkan($mitra, 'Uji')['token'];

        $this->postJson("/api/v1/claims/{$klaim->id}/cancel", [], ['Authorization' => 'Bearer '.$token])
            ->assertOk()
            ->assertJsonPath('data.status', 'dibatalkan');

        $this->assertSame('tersedia', $donasi->fresh()->status);
    }
}
