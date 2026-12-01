<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use App\Services\ClaimService;
use App\Services\HaversineService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MitraMatchingAndClaimTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Daftar donasi mitra terurut dari jarak terdekat, sesuai jalur dan belum lewat batas aman, dengan empty state.
     */
    public function test_daftar_donasi_mitra_urut_jarak_terdekat_dan_mendukung_empty_state_serta_paginasi(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));

        $mitra = User::factory()->mitra('distribusi')->verified()->create([
            'latitude' => -6.8200000,
            'longitude' => 107.1400000,
        ]);

        // Empty state sebelum ada donasi cocok
        $this->actingAs($mitra)
            ->get(route('mitra.donations.index'))
            ->assertOk()
            ->assertSee('Belum ada donasi tersedia saat ini');

        $picDekat = User::factory()->pic()->create([
            'latitude' => -6.8210000,
            'longitude' => 107.1410000,
        ]);
        $picSedang = User::factory()->pic()->create([
            'latitude' => -6.8350000,
            'longitude' => 107.1450000,
        ]);
        $picJauh = User::factory()->pic()->create([
            'latitude' => -6.8600000,
            'longitude' => 107.1600000,
        ]);

        $donasiJauh = FoodDonation::factory()->create([
            'pic_id' => $picJauh->id,
            'menu_name' => 'Menu Lokasi Jauh',
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(2),
        ]);
        $donasiDekat = FoodDonation::factory()->create([
            'pic_id' => $picDekat->id,
            'menu_name' => 'Menu Lokasi Dekat',
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(2),
        ]);
        $donasiSedang = FoodDonation::factory()->create([
            'pic_id' => $picSedang->id,
            'menu_name' => 'Menu Lokasi Sedang',
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(2),
        ]);

        // Donasi yang tidak boleh tampil: kedaluwarsa, sudah diklaim, dan jalur daur_ulang
        FoodDonation::factory()->create([
            'pic_id' => $picDekat->id,
            'menu_name' => 'Menu Kedaluwarsa',
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->subMinute(),
        ]);
        FoodDonation::factory()->create([
            'pic_id' => $picDekat->id,
            'menu_name' => 'Menu Sudah Diklaim',
            'route' => 'distribusi',
            'status' => 'diklaim',
            'safe_until' => now()->addHours(2),
        ]);
        FoodDonation::factory()->daurUlang()->create([
            'pic_id' => $picDekat->id,
            'menu_name' => 'Menu Daur Ulang',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(2),
        ]);

        $response = $this->actingAs($mitra)->get(route('mitra.donations.index'));
        $response->assertOk();
        $response->assertDontSee('Menu Kedaluwarsa');
        $response->assertDontSee('Menu Sudah Diklaim');
        $response->assertDontSee('Menu Daur Ulang');

        $daftar = $response->viewData('donations');
        $this->assertCount(3, $daftar);
        $this->assertSame(
            [$donasiDekat->id, $donasiSedang->id, $donasiJauh->id],
            $daftar->pluck('id')->all()
        );

        // Tambah 9 donasi lagi (total 12) untuk memverifikasi paginate(10)
        FoodDonation::factory()->count(9)->create([
            'pic_id' => $picJauh->id,
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(2),
        ]);

        $pageTwo = $this->actingAs($mitra)->get(route('mitra.donations.index', ['page' => 2]));
        $pageTwo->assertOk();
        $this->assertCount(2, $pageTwo->viewData('donations'));
    }

    /**
     * Mitra tidak terverifikasi ditolak 403 pada seluruh rute donasi dan klaim.
     */
    public function test_mitra_tidak_terverifikasi_mendapat_status_403(): void
    {
        $unverifiedMitra = User::factory()->mitra('distribusi')->unverifiedMitra()->create();
        $verifiedMitra = User::factory()->mitra('distribusi')->verified()->create();
        $donation = FoodDonation::factory()->create([
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(2),
        ]);
        $claim = Claim::factory()->create([
            'food_donation_id' => $donation->id,
            'mitra_id' => $verifiedMitra->id,
        ]);

        $this->actingAs($unverifiedMitra)->get(route('mitra.donations.index'))->assertForbidden();
        $this->actingAs($unverifiedMitra)->post(route('mitra.donations.claim', $donation))->assertForbidden();
        $this->actingAs($unverifiedMitra)->get(route('mitra.claims.index'))->assertForbidden();
        $this->actingAs($unverifiedMitra)->post(route('mitra.claims.complete', $claim))->assertForbidden();
        $this->actingAs($unverifiedMitra)->post(route('mitra.claims.reject', $claim), [
            'reject_reason' => 'Alasan',
        ])->assertForbidden();
    }

    /**
     * Mitra terverifikasi berhasil mengklaim donasi yang cocok dan aktivitas tercatat ke activity_logs.
     */
    public function test_klaim_sukses_membuat_claim_ubah_status_donasi_dan_catat_log(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));

        $pic = User::factory()->pic()->create([
            'latitude' => -6.8195200,
            'longitude' => 107.1408500,
        ]);
        $mitra = User::factory()->mitra('distribusi')->verified()->create([
            'latitude' => -6.8264100,
            'longitude' => 107.1389200,
        ]);
        $donation = FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'menu_name' => 'Nasi Ayam Bakar',
            'portions' => 30,
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(2),
        ]);

        $expectedDistance = round(
            app(HaversineService::class)->hitungJarakKm(
                -6.8195200,
                107.1408500,
                -6.8264100,
                107.1389200
            ),
            2
        );

        $response = $this->actingAs($mitra)->post(route('mitra.donations.claim', $donation));

        $response->assertRedirect(route('mitra.claims.index'));
        $response->assertSessionHas('success');

        $claim = Claim::query()->firstOrFail();
        $donation->refresh();

        $this->assertSame($mitra->id, $claim->mitra_id);
        $this->assertSame($donation->id, $claim->food_donation_id);
        $this->assertSame('menunggu', $claim->status);
        $this->assertEqualsWithDelta($expectedDistance, $claim->distance_km, 0.01);
        $this->assertNotNull($claim->claimed_at);
        $this->assertSame('diklaim', $donation->status);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $mitra->id,
            'food_donation_id' => $donation->id,
            'action' => 'donasi_diklaim',
        ]);
    }

    /**
     * Klaim ganda atas donasi yang sama ditolak sehingga hanya satu mitra yang berhasil.
     */
    public function test_klaim_ganda_ditolak_hanya_satu_yang_berhasil(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));

        $mitraSatu = User::factory()->mitra('distribusi')->verified()->create();
        $mitraDua = User::factory()->mitra('distribusi')->verified()->create();
        $donation = FoodDonation::factory()->create([
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(2),
        ]);

        // Mitra pertama berhasil mengklaim
        $this->actingAs($mitraSatu)
            ->post(route('mitra.donations.claim', $donation))
            ->assertRedirect(route('mitra.claims.index'));

        // Mitra kedua mencoba mengklaim donasi yang sama harus ditolak
        $this->actingAs($mitraDua)
            ->from(route('mitra.donations.index'))
            ->post(route('mitra.donations.claim', $donation))
            ->assertRedirect(route('mitra.donations.index'))
            ->assertSessionHasErrors('claim');

        $this->assertDatabaseCount('claims', 1);
        $this->assertDatabaseHas('claims', [
            'food_donation_id' => $donation->id,
            'mitra_id' => $mitraSatu->id,
        ]);

        // Pemanggilan langsung ke ClaimService juga menolak klaim ganda
        $this->expectException(ValidationException::class);
        app(ClaimService::class)->klaim($mitraDua, $donation);
    }

    /**
     * Klaim terhadap donasi yang sudah melewati safe_until ditolak.
     */
    public function test_klaim_donasi_kedaluwarsa_ditolak(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 14, 0, 0, 'Asia/Jakarta'));

        $mitra = User::factory()->mitra('distribusi')->verified()->create();
        $donation = FoodDonation::factory()->create([
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->subMinute(),
        ]);

        $this->actingAs($mitra)
            ->from(route('mitra.donations.index'))
            ->post(route('mitra.donations.claim', $donation))
            ->assertRedirect(route('mitra.donations.index'))
            ->assertSessionHasErrors('claim');

        $this->assertDatabaseCount('claims', 0);
        $this->assertSame('tersedia', $donation->fresh()->status);
    }

    /**
     * Mitra dengan mitra_type yang tidak sesuai jalur donasi ditolak saat mengklaim.
     */
    public function test_mitra_jalur_salah_ditolak(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));

        $mitraDaurUlang = User::factory()->mitra('daur_ulang')->verified()->create();
        $donasiDistribusi = FoodDonation::factory()->create([
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(2),
        ]);

        $this->actingAs($mitraDaurUlang)
            ->from(route('mitra.donations.index'))
            ->post(route('mitra.donations.claim', $donasiDistribusi))
            ->assertRedirect(route('mitra.donations.index'))
            ->assertSessionHasErrors('claim');

        $this->assertDatabaseCount('claims', 0);
        $this->assertSame('tersedia', $donasiDistribusi->fresh()->status);
    }

    /**
     * Mitra dapat menyelesaikan serah terima dan menolak serah terima dengan alasan wajib serta mencatat log.
     */
    public function test_konfirmasi_selesai_dan_tolak_serah_terima_dengan_validasi_alasan_serta_log(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));

        $mitra = User::factory()->mitra('distribusi')->verified()->create();

        $donasiSelesai = FoodDonation::factory()->create([
            'menu_name' => 'Menu Selesai',
            'route' => 'distribusi',
            'status' => 'diklaim',
            'safe_until' => now()->addHours(2),
        ]);
        $claimSelesai = Claim::factory()->create([
            'food_donation_id' => $donasiSelesai->id,
            'mitra_id' => $mitra->id,
            'status' => 'menunggu',
        ]);

        // Konfirmasi selesai
        $this->actingAs($mitra)
            ->post(route('mitra.claims.complete', $claimSelesai))
            ->assertRedirect(route('mitra.claims.index'))
            ->assertSessionHas('success');

        $claimSelesai->refresh();
        $donasiSelesai->refresh();
        $this->assertSame('selesai', $claimSelesai->status);
        $this->assertNotNull($claimSelesai->picked_up_at);
        $this->assertSame('selesai', $donasiSelesai->status);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $mitra->id,
            'food_donation_id' => $donasiSelesai->id,
            'action' => 'serah_terima_selesai',
        ]);

        // Penolakan tanpa alasan harus gagal validasi
        $donasiDitolak = FoodDonation::factory()->create([
            'menu_name' => 'Menu Ditolak',
            'route' => 'distribusi',
            'status' => 'diklaim',
            'safe_until' => now()->addHours(2),
        ]);
        $claimDitolak = Claim::factory()->create([
            'food_donation_id' => $donasiDitolak->id,
            'mitra_id' => $mitra->id,
            'status' => 'menunggu',
        ]);

        $this->actingAs($mitra)
            ->from(route('mitra.claims.index'))
            ->post(route('mitra.claims.reject', $claimDitolak), [
                'reject_reason' => '',
            ])
            ->assertRedirect(route('mitra.claims.index'))
            ->assertSessionHasErrors('reject_reason');

        $this->assertSame('menunggu', $claimDitolak->fresh()->status);

        // Penolakan dengan alasan valid berhasil dan tercatat di log
        $this->actingAs($mitra)
            ->post(route('mitra.claims.reject', $claimDitolak), [
                'reject_reason' => 'Aroma makanan sudah berubah asam.',
            ])
            ->assertRedirect(route('mitra.claims.index'))
            ->assertSessionHas('success');

        $claimDitolak->refresh();
        $donasiDitolak->refresh();
        $this->assertSame('ditolak', $claimDitolak->status);
        $this->assertSame('Aroma makanan sudah berubah asam.', $claimDitolak->reject_reason);
        // Penolakan pada jalur distribusi otomatis me-reroute donasi ke daur_ulang dengan status tersedia
        $this->assertSame('daur_ulang', $donasiDitolak->route);
        $this->assertSame('tersedia', $donasiDitolak->status);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $mitra->id,
            'food_donation_id' => $donasiDitolak->id,
            'action' => 'serah_terima_ditolak',
        ]);
    }

    /**
     * Mitra tidak bisa melihat di riwayat ataupun memproses klaim milik mitra lain (403).
     */
    public function test_mitra_tidak_bisa_melihat_atau_memproses_klaim_orang_lain(): void
    {
        $mitraPemilik = User::factory()->mitra('distribusi')->verified()->create();
        $mitraLain = User::factory()->mitra('distribusi')->verified()->create();

        $donasi = FoodDonation::factory()->create([
            'menu_name' => 'Menu Eksklusif Pemilik',
            'route' => 'distribusi',
            'status' => 'diklaim',
        ]);
        $claimPemilik = Claim::factory()->create([
            'food_donation_id' => $donasi->id,
            'mitra_id' => $mitraPemilik->id,
            'status' => 'menunggu',
        ]);

        // Policy menolak mitra lain melihat dan memproses klaim
        $this->assertFalse(Gate::forUser($mitraLain)->allows('view', $claimPemilik));
        $this->assertFalse(Gate::forUser($mitraLain)->allows('process', $claimPemilik));

        // Riwayat klaim mitra lain tidak menampilkan klaim milik mitra pemilik
        $this->actingAs($mitraLain)
            ->get(route('mitra.claims.index'))
            ->assertOk()
            ->assertSee('Belum ada riwayat klaim')
            ->assertDontSee('Menu Eksklusif Pemilik');

        // Mitra lain mendapat 403 saat mencoba menyelesaikan atau menolak klaim orang lain
        $this->actingAs($mitraLain)->post(route('mitra.claims.complete', $claimPemilik))->assertForbidden();
        $this->actingAs($mitraLain)->post(route('mitra.claims.reject', $claimPemilik), [
            'reject_reason' => 'Bukan milik saya',
        ])->assertForbidden();

        $this->assertSame('menunggu', $claimPemilik->fresh()->status);
    }

    /**
     * Riwayat klaim mitra mendukung paginasi 10 item per halaman.
     */
    public function test_riwayat_klaim_mitra_menggunakan_paginate_sepuluh(): void
    {
        $mitra = User::factory()->mitra('distribusi')->verified()->create();

        Claim::factory()->count(12)->create([
            'mitra_id' => $mitra->id,
        ]);

        $pageOne = $this->actingAs($mitra)->get(route('mitra.claims.index'));
        $pageOne->assertOk();
        $this->assertCount(10, $pageOne->viewData('claims'));

        $pageTwo = $this->actingAs($mitra)->get(route('mitra.claims.index', ['page' => 2]));
        $pageTwo->assertOk();
        $this->assertCount(2, $pageTwo->viewData('claims'));
    }
}
