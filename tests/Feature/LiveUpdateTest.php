<?php

namespace Tests\Feature;

use App\Models\FoodDonation;
use App\Models\User;
use App\Services\ImpactService;
use App\Services\LiveUpdateService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/**
 * Pembaruan langsung: token versi per peran, penutupan kedaluwarsa malas, dan batas idle.
 */
class LiveUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_tamu_tidak_bisa_meminta_token_langsung(): void
    {
        $this->getJson(route('live.token'))->assertUnauthorized();
    }

    public function test_token_dan_lencana_dikembalikan_tanpa_cache(): void
    {
        $mitra = User::factory()->mitra('distribusi')->verified()->create();
        FoodDonation::factory()->create(['route' => 'distribusi', 'status' => 'tersedia', 'safe_until' => now()->addHours(2)]);

        $respons = $this->actingAs($mitra)->getJson(route('live.token'));

        $respons->assertOk()->assertJsonStructure(['token', 'badge']);
        $this->assertSame(1, $respons->json('badge'));
        $this->assertStringContainsString('no-store', (string) $respons->headers->get('Cache-Control'));
    }

    public function test_token_pic_berubah_saat_donasinya_berubah_tetapi_tidak_oleh_pic_lain(): void
    {
        $picA = User::factory()->pic()->create();
        $picB = User::factory()->pic()->create();
        $donasiA = FoodDonation::factory()->create(['pic_id' => $picA->id, 'status' => 'tersedia', 'safe_until' => now()->addHours(2)]);

        $service = app(LiveUpdateService::class);
        $awalA = $service->token($picA);

        // Donasi milik PIC lain tidak boleh mengubah token PIC A
        Carbon::setTestNow(now()->addMinute());
        FoodDonation::factory()->create(['pic_id' => $picB->id]);
        $this->assertSame($awalA, $service->token($picA));

        // Perubahan status donasi miliknya mengubah token
        $donasiA->update(['status' => 'selesai']);
        $this->assertNotSame($awalA, $service->token($picA));
    }

    public function test_token_mitra_berubah_saat_donasi_baru_pada_jalurnya_muncul(): void
    {
        $mitra = User::factory()->mitra('distribusi')->verified()->create();
        $service = app(LiveUpdateService::class);
        $awal = $service->token($mitra);

        FoodDonation::factory()->create(['route' => 'distribusi', 'status' => 'tersedia', 'safe_until' => now()->addHours(2)]);

        $this->assertNotSame($awal, $service->token($mitra));
    }

    public function test_token_mitra_berubah_saat_status_donasi_berubah_walau_ada_baris_bertanggal_masa_depan(): void
    {
        $mitra = User::factory()->mitra('distribusi')->verified()->create();
        $service = app(LiveUpdateService::class);

        // Baris dengan updated_at di masa depan tidak boleh menutupi perubahan nyata
        FoodDonation::factory()->create(['route' => 'distribusi', 'status' => 'selesai', 'updated_at' => now()->addHour()]);
        $donasi = FoodDonation::factory()->create(['route' => 'distribusi', 'status' => 'tersedia', 'safe_until' => now()->addHours(2)]);
        $awal = $service->token($mitra);

        $donasi->forceFill(['status' => 'diklaim'])->save();
        $setelahKlaim = $service->token($mitra);
        $this->assertNotSame($awal, $setelahKlaim);

        $donasi->forceFill(['status' => 'tersedia'])->save();
        $this->assertNotSame($setelahKlaim, $service->token($mitra));
    }

    public function test_token_mitra_berubah_saat_diverifikasi(): void
    {
        $mitra = User::factory()->mitra('distribusi')->unverifiedMitra()->create();
        $service = app(LiveUpdateService::class);
        $awal = $service->token($mitra);

        // is_verified sengaja tidak mass-assignable, sama seperti di AdminService
        $mitra->is_verified = true;
        $mitra->save();

        $this->assertNotSame($awal, $service->token($mitra->fresh()));
    }

    public function test_token_admin_berubah_saat_ada_donasi_baru(): void
    {
        $admin = User::factory()->admin()->create();
        $service = app(LiveUpdateService::class);
        $awal = $service->token($admin);

        FoodDonation::factory()->create();

        $this->assertNotSame($awal, $service->token($admin));
    }

    public function test_donasi_lewat_batas_ditutup_otomatis_saat_ada_permintaan_masuk(): void
    {
        Cache::forget('sisaguna:kedaluwarsa-malas');
        $pic = User::factory()->pic()->create();
        $donasi = FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->subMinutes(5),
        ]);

        $this->actingAs($pic)->getJson(route('live.token'))->assertOk();

        $this->assertSame('kedaluwarsa', $donasi->fresh()->status);
    }

    public function test_polling_latar_belakang_tidak_memperpanjang_batas_idle(): void
    {
        $pic = User::factory()->pic()->create();
        $dulu = now()->subMinutes(10)->getTimestamp();

        // Polling pasif: waktu aktivitas terakhir tidak berubah
        $this->actingAs($pic)->withSession(['last_activity_at' => $dulu])->getJson(route('live.token'))->assertOk();
        $this->assertSame($dulu, session('last_activity_at'));

        // Polling yang ditandai aktivitas nyata: waktu diperbarui
        $this->actingAs($pic)->withSession(['last_activity_at' => $dulu])->getJson(route('live.token', ['aktif' => 1]))->assertOk();
        $this->assertGreaterThan($dulu, session('last_activity_at'));
    }

    public function test_polling_pasif_tetap_mengakhiri_sesi_yang_idle_lebih_dari_30_menit(): void
    {
        $pic = User::factory()->pic()->create();

        $this->actingAs($pic)
            ->withSession(['last_activity_at' => now()->subMinutes(45)->getTimestamp()])
            ->getJson(route('live.token'))
            ->assertUnauthorized();
    }

    public function test_halaman_live_memuat_konfigurasi_dan_halaman_lain_tidak(): void
    {
        $pic = User::factory()->pic()->create();

        $this->actingAs($pic)->get(route('pic.dashboard'))
            ->assertOk()
            ->assertSee('data-live-config', false)
            ->assertSee('data-mode="halaman"', false);

        $this->actingAs($pic)->get(route('pic.donations.create'))
            ->assertOk()
            ->assertDontSee('data-live-config', false);
    }

    public function test_ringkasan_dampak_langsung_akurat_setelah_donasi_berubah(): void
    {
        $service = app(ImpactService::class);
        $awal = $service->ringkasanDampak()['total_donasi'];

        FoodDonation::factory()->create();

        $this->assertSame($awal + 1, $service->ringkasanDampak()['total_donasi']);
    }
}
