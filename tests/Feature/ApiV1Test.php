<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use App\Services\ApiTokenService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** @return array<string, string> */
    private function header(User $user): array
    {
        $hasil = app(ApiTokenService::class)->terbitkan($user, 'Uji');

        return ['Authorization' => 'Bearer '.$hasil['token'], 'Accept' => 'application/json'];
    }

    public function test_login_menerbitkan_token_dan_hanya_hash_yang_disimpan(): void
    {
        $user = User::factory()->pic()->create(['email' => 'pic.api@contoh.id', 'password' => 'rahasia-aman-1']);

        $respons = $this->postJson('/api/v1/auth/login', [
            'email' => 'pic.api@contoh.id',
            'password' => 'rahasia-aman-1',
            'device_name' => 'Ponsel uji',
        ])->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.role', 'pic')
            ->assertJsonMissingPath('user.password');

        $token = (string) $respons->json('token');
        [, $acak] = explode('|', $token, 2);

        $baris = ApiToken::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(hash('sha256', $acak), $baris->token_hash);
        $this->assertStringNotContainsString($acak, json_encode($baris->getAttributes()));

        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer '.$token])
            ->assertOk()
            ->assertJsonPath('data.email', 'pic.api@contoh.id');
    }

    public function test_login_salah_dibatasi_dan_galat_selalu_json(): void
    {
        User::factory()->pic()->create(['email' => 'pic.api@contoh.id']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => 'pic.api@contoh.id', 'password' => 'salah'])
                ->assertStatus(422)
                ->assertJsonValidationErrors('email');
        }

        $this->postJson('/api/v1/auth/login', ['email' => 'pic.api@contoh.id', 'password' => 'salah'])
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', fn (string $pesan): bool => str_contains($pesan, 'Terlalu banyak percobaan'));
    }

    public function test_tanpa_token_token_palsu_atau_kedaluwarsa_ditolak_401(): void
    {
        $this->getJson('/api/v1/auth/me')->assertStatus(401)->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer 1|palsu'])->assertStatus(401);
        $this->getJson('/api/v1/auth/me', ['Authorization' => 'Bearer abc'])->assertStatus(401);

        $user = User::factory()->pic()->create();
        $header = $this->header($user);
        ApiToken::query()->update(['expires_at' => now()->subMinute()]);

        $this->getJson('/api/v1/auth/me', $header)->assertStatus(401);
    }

    public function test_logout_mencabut_token(): void
    {
        $header = $this->header(User::factory()->pic()->create());

        $this->postJson('/api/v1/auth/logout', [], $header)->assertOk();
        $this->assertSame(0, ApiToken::query()->count());
        $this->getJson('/api/v1/auth/me', $header)->assertStatus(401);
    }

    public function test_pic_membuat_donasi_lewat_api_dengan_aturan_bgn_yang_sama(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));
        $pic = User::factory()->pic()->create();

        $this->postJson('/api/v1/donations', [
            'menu_name' => 'Nasi Ayam API',
            'portions' => 20,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => now()->subHour()->format('Y-m-d H:i:s'),
            'declaration_confirmed' => true,
        ], $this->header($pic))
            ->assertCreated()
            ->assertJsonPath('data.route', 'distribusi')
            ->assertJsonPath('data.status', 'tersedia');

        // Lewat batas 4 jam: masuk jalur daur ulang
        $this->postJson('/api/v1/donations', [
            'menu_name' => 'Nasi Lama',
            'portions' => 5,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => now()->subHours(6)->format('Y-m-d H:i:s'),
        ], $this->header($pic))
            ->assertCreated()
            ->assertJsonPath('data.route', 'daur_ulang');

        // Validasi gagal tetap berupa JSON 422
        $this->postJson('/api/v1/donations', ['portions' => 0], $this->header($pic))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['menu_name', 'portions']);

        $this->getJson('/api/v1/donations', $this->header($pic))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_role_dan_verifikasi_dibatasi(): void
    {
        $pic = User::factory()->pic()->create();
        $mitraBaru = User::factory()->mitra('distribusi')->unverifiedMitra()->create();
        $mitra = User::factory()->mitra('distribusi')->verified()->create();

        $this->getJson('/api/v1/claims', $this->header($pic))->assertForbidden();
        $this->getJson('/api/v1/admin/impact', $this->header($pic))->assertForbidden();
        $this->postJson('/api/v1/donations', [], $this->header($mitra))->assertForbidden();
        $this->getJson('/api/v1/donations', $this->header($mitraBaru))->assertForbidden();
        $this->getJson('/api/v1/claims', $this->header($mitraBaru))->assertForbidden();
    }

    public function test_mitra_mengklaim_dan_menyelesaikan_donasi_tanpa_klaim_ganda(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));

        $mitra1 = User::factory()->mitra('distribusi')->verified()->create();
        $mitra2 = User::factory()->mitra('distribusi')->verified()->create();
        $donasi = FoodDonation::factory()->create([
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(3),
        ]);

        $this->getJson('/api/v1/donations', $this->header($mitra1))
            ->assertOk()
            ->assertJsonPath('data.0.id', $donasi->id);

        $klaimId = $this->postJson("/api/v1/donations/{$donasi->id}/claim", [], $this->header($mitra1))
            ->assertCreated()
            ->assertJsonPath('data.status', 'menunggu')
            ->json('data.id');

        // Mitra lain tidak bisa mengklaim donasi yang sama
        $this->postJson("/api/v1/donations/{$donasi->id}/claim", [], $this->header($mitra2))
            ->assertStatus(422);
        $this->assertSame(1, Claim::query()->count());

        // Mitra lain tidak boleh memproses klaim milik orang lain
        $this->postJson("/api/v1/claims/{$klaimId}/complete", [], $this->header($mitra2))->assertForbidden();

        $this->postJson("/api/v1/claims/{$klaimId}/complete", [], $this->header($mitra1))
            ->assertOk()
            ->assertJsonPath('data.status', 'selesai');

        $this->assertSame('selesai', $donasi->refresh()->status);
        $this->getJson('/api/v1/claims', $this->header($mitra1))->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_penolakan_klaim_lewat_api_mengalihkan_donasi(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));

        $mitra = User::factory()->mitra('distribusi')->verified()->create();
        $donasi = FoodDonation::factory()->create([
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(3),
        ]);

        $klaimId = $this->postJson("/api/v1/donations/{$donasi->id}/claim", [], $this->header($mitra))->json('data.id');

        $this->postJson("/api/v1/claims/{$klaimId}/reject", [], $this->header($mitra))
            ->assertStatus(422)
            ->assertJsonValidationErrors('reject_reason');

        $this->postJson("/api/v1/claims/{$klaimId}/reject", ['reject_reason' => 'Segel terbuka di jalan'], $this->header($mitra))
            ->assertOk()
            ->assertJsonPath('data.status', 'ditolak');

        $this->assertSame('daur_ulang', $donasi->refresh()->route);
    }

    public function test_admin_melihat_dampak_memverifikasi_mitra_dan_membaca_log(): void
    {
        $admin = User::factory()->admin()->create();
        $mitraBaru = User::factory()->mitra('distribusi')->unverifiedMitra()->create();
        FoodDonation::factory()->count(2)->create();

        $header = $this->header($admin);

        $this->getJson('/api/v1/admin/impact', $header)
            ->assertOk()
            ->assertJsonPath('data.total_donasi', 2);

        $this->postJson("/api/v1/admin/mitra/{$mitraBaru->id}/verify", [], $header)
            ->assertOk()
            ->assertJsonPath('data.is_verified', true);

        $this->getJson('/api/v1/admin/mitra', $header)->assertOk()->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/admin/logs', $header)
            ->assertOk()
            ->assertJsonPath('data.0.action', 'mitra_diverifikasi');

        $this->postJson("/api/v1/admin/mitra/{$mitraBaru->id}/revoke", [], $header)
            ->assertOk()
            ->assertJsonPath('data.is_verified', false);
    }

    public function test_respons_api_membawa_header_keamanan_dan_tidak_memakai_cookie_session(): void
    {
        $respons = $this->getJson('/api/v1/auth/me', $this->header(User::factory()->pic()->create()))->assertOk();

        $respons->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY');
        $this->assertEmpty($respons->headers->getCookies());
    }
}
