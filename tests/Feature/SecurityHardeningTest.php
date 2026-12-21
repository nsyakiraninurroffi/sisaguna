<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Header keamanan HTTP wajib hadir pada respons web publik maupun terautentikasi.
     */
    public function test_security_headers_terpasang_pada_respons_web(): void
    {
        $admin = User::factory()->admin()->create();

        $guestResponse = $this->get(route('login'));
        $guestResponse->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $authResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
        $authResponse->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    /**
     * CSP membatasi sumber ke asal sendiri dan skrip/gaya inline hanya boleh yang bernonce.
     */
    public function test_csp_terpasang_dengan_nonce_yang_sama_pada_tag_inline(): void
    {
        $respons = $this->get(route('login'))->assertOk();
        $csp = $respons->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);

        $this->assertSame(1, preg_match("/script-src 'self' 'nonce-([^']+)'/", $csp, $cocok));
        $respons->assertSee('<script nonce="'.$cocok[1].'">', false);
        $respons->assertSee('<style nonce="'.$cocok[1].'">', false);
    }

    public function test_header_keamanan_juga_terpasang_pada_halaman_404_dan_api(): void
    {
        $this->get('/halaman-yang-tidak-ada-sama-sekali')
            ->assertNotFound()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy');

        $this->getJson('/api/v1/donations')
            ->assertUnauthorized()
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_nonce_csp_berbeda_di_setiap_permintaan_dan_hsts_hanya_lewat_https(): void
    {
        $satu = $this->get(route('login'))->headers->get('Content-Security-Policy');
        $dua = $this->get(route('login'))->headers->get('Content-Security-Policy');

        $this->assertNotSame($satu, $dua);
        $this->get(route('login'))->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost'.route('login', [], false))->assertHeader('Strict-Transport-Security');
    }

    public function test_seeder_demo_diblokir_di_production(): void
    {
        $this->app['env'] = 'production';

        app(DatabaseSeeder::class)->run();

        $this->assertDatabaseCount('users', 0);
    }

    /**
     * Konfigurasi session aman diterapkan dan sesi tidak aktif lebih dari 30 menit otomatis logout.
     */
    public function test_konfigurasi_session_aman_dan_timeout_idle_30_menit(): void
    {
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
        $this->assertSame(120, (int) config('session.lifetime'));

        Carbon::setTestNow(Carbon::create(2026, 12, 1, 9, 0, 0, 'Asia/Jakarta'));

        $pic = User::factory()->pic()->create([
            'email' => 'pic.idle@foodrescue.test',
        ]);

        // Masuk via form login agar timestamp aktivitas awal terekam di session
        $this->post(route('login.attempt'), [
            'email' => 'pic.idle@foodrescue.test',
            'password' => 'password',
        ])->assertRedirect(route('pic.dashboard'));

        // Masih aktif dalam batas 29 menit -> tetap dapat mengakses halaman PIC
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 9, 29, 0, 'Asia/Jakarta'));
        $this->get(route('pic.dashboard'))->assertOk();
        $this->assertAuthenticatedAs($pic);

        // Tidak aktif lebih dari 30 menit sejak request terakhir (09:29 -> 10:00 = 31 menit)
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));
        $expiredResponse = $this->get(route('pic.dashboard'));

        $expiredResponse->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Sesi Anda telah berakhir karena tidak aktif lebih dari 30 menit. Silakan masuk kembali.');

        $this->assertGuest();
    }

    /**
     * Rate limit tambahan (30/menit per pengguna) pada rute POST sensitif mengembalikan 429 saat terlampaui.
     */
    public function test_rate_limit_tambahan_pada_aksi_sensitif_mengembalikan_429(): void
    {
        $pic = User::factory()->pic()->create();
        $mitra = User::factory()->mitra('distribusi')->verified()->create();
        $donasi = FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(2),
        ]);
        $claim = Claim::factory()->create([
            'food_donation_id' => $donasi->id,
            'mitra_id' => $mitra->id,
            'status' => 'menunggu',
        ]);

        // 30 permintaan pertama untuk PIC membuat donasi melewati throttle (gagal validasi 302)
        for ($i = 0; $i < 30; $i++) {
            $response = $this->actingAs($pic)->post(route('pic.donations.store'), []);
            $this->assertNotEquals(429, $response->getStatusCode());
        }

        // Permintaan ke-31 dalam 1 menit ditolak dengan HTTP 429 Too Many Requests
        $this->actingAs($pic)
            ->post(route('pic.donations.store'), [])
            ->assertStatus(429);

        // Rate limit berlaku per pengguna; mitra punya kuota terpisah untuk klaim/selesai/tolak
        $routesMitra = [
            route('mitra.donations.claim', $donasi),
            route('mitra.claims.complete', $claim),
            route('mitra.claims.reject', $claim),
        ];

        for ($i = 0; $i < 30; $i++) {
            $targetUrl = $routesMitra[$i % count($routesMitra)];
            $response = $this->actingAs($mitra)->post($targetUrl, []);
            $this->assertNotEquals(429, $response->getStatusCode());
        }

        foreach ($routesMitra as $targetUrl) {
            $this->actingAs($mitra)
                ->post($targetUrl, [])
                ->assertStatus(429);
        }
    }

    /**
     * Audit seluruh rute web: setiap rute selain whitelist login wajib memakai auth dan mengarahkan tamu ke login.
     */
    public function test_audit_seluruh_rute_selain_whitelist_mengarahkan_tamu_ke_login(): void
    {
        $whitelistNames = ['home', 'login', 'login.attempt', 'api.v1.auth.login'];
        $whitelistUris = ['up'];

        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(function (RoutingRoute $route) use ($whitelistNames, $whitelistUris): bool {
                $name = (string) ($route->getName() ?? '');
                $uri = ltrim($route->uri(), '/');

                if (in_array($name, $whitelistNames, true) || in_array($uri, $whitelistUris, true)) {
                    return false;
                }

                // Abaikan rute internal framework yang bukan endpoint aplikasi jika ada
                return ! str_starts_with($uri, '_');
            });

        $this->assertNotEmpty($routes, 'Daftar rute terproteksi tidak boleh kosong.');

        foreach ($routes as $route) {
            $middlewares = $route->gatherMiddleware();

            // Rute API memakai token Bearer: tamu mendapat 401 JSON, bukan redirect
            if (str_starts_with($route->uri(), 'api/')) {
                $this->assertContains('auth.token', $middlewares, "Rute API [{$route->uri()}] tidak dilindungi auth.token.");

                $uriApi = '/'.preg_replace('/\{[^}]+\}/', '1', $route->uri());
                $metode = collect($route->methods())->first(fn (string $m): bool => ! in_array($m, ['HEAD', 'OPTIONS'], true)) ?? 'GET';
                $this->json($metode, $uriApi)->assertStatus(401);

                continue;
            }

            $this->assertContains(
                'auth',
                $middlewares,
                "Rute [{$route->uri()}] tidak dilindungi middleware auth."
            );

            $uri = preg_replace('/\{[^}]+\}/', '1', $route->uri());
            $url = '/'.ltrim((string) $uri, '/');
            $method = collect($route->methods())
                ->first(fn (string $m): bool => ! in_array($m, ['HEAD', 'OPTIONS'], true)) ?? 'GET';

            $response = $this->call($method, $url);
            $response->assertRedirect(
                route('login'),
                "Tamu yang mengakses {$method} {$url} harus diarahkan ke login."
            );
        }
    }

    /**
     * Audit IDOR dan proteksi foto private: hanya pihak terotorisasi sesuai Policy yang bisa mengakses.
     */
    public function test_idor_dan_foto_private_hanya_bisa_diakses_pengguna_terotorisasi(): void
    {
        Storage::fake('private');
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));

        $admin = User::factory()->admin()->create();
        $picA = User::factory()->pic()->create();
        $picB = User::factory()->pic()->create();
        $mitraDist1 = User::factory()->mitra('distribusi')->verified()->create();
        $mitraDist2 = User::factory()->mitra('distribusi')->verified()->create();
        $mitraDaurUlang = User::factory()->mitra('daur_ulang')->verified()->create();
        $mitraBaru = User::factory()->mitra('distribusi')->unverifiedMitra()->create();

        $fotoValid = UploadedFile::fake()->image('makanan-mbg.jpg', 200, 150);

        $this->actingAs($picA)->post(route('pic.donations.store'), [
            'menu_name' => 'Nasi Ayam Segel',
            'portions' => 30,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => '2026-12-01T09:30',
            'photo' => $fotoValid,
            'declaration_confirmed' => '1',
        ])->assertRedirect(route('pic.donations.index'));

        $donasi = FoodDonation::query()->firstOrFail();
        $this->assertNotNull($donasi->photo_path);
        Storage::disk('private')->assertExists($donasi->photo_path);

        // Keluarkan sesi PIC A agar request berikutnya murni sebagai tamu (unauthenticated)
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->get(route('donations.photo', $donasi))->assertRedirect(route('login'));

        // Pemilik (PIC A), Admin, dan mitra distribusi terverifikasi boleh melihat foto saat donasi tersedia
        $this->actingAs($picA)->get(route('donations.photo', $donasi))->assertOk();
        $this->actingAs($admin)->get(route('donations.photo', $donasi))->assertOk();
        $this->actingAs($mitraDist1)->get(route('donations.photo', $donasi))->assertOk();

        // PIC lain, mitra belum verifikasi, dan mitra beda jalur ditolak 403
        $this->actingAs($picB)->get(route('donations.photo', $donasi))->assertForbidden();
        $this->actingAs($picB)->get(route('pic.donations.show', $donasi))->assertForbidden();
        $this->actingAs($mitraBaru)->get(route('donations.photo', $donasi))->assertForbidden();
        $this->actingAs($mitraDaurUlang)->get(route('donations.photo', $donasi))->assertForbidden();

        // Mitra Distribusi 1 mengklaim donasi tersebut
        $this->actingAs($mitraDist1)->post(route('mitra.donations.claim', $donasi))
            ->assertRedirect(route('mitra.claims.index'));
        $claim = Claim::query()->firstOrFail();

        // Setelah diklaim, Mitra Distribusi 1 (pengklaim) tetap boleh lihat foto, Mitra Distribusi 2 ditolak 403
        $this->actingAs($mitraDist1)->get(route('donations.photo', $donasi))->assertOk();
        $this->actingAs($mitraDist2)->get(route('donations.photo', $donasi))->assertForbidden();

        // IDOR klaim: Mitra 2 tidak dapat menyelesaikan atau menolak klaim milik Mitra 1 lewat ID URL
        $this->actingAs($mitraDist2)->post(route('mitra.claims.complete', $claim))->assertForbidden();
        $this->actingAs($mitraDist2)->post(route('mitra.claims.reject', $claim), [
            'reject_reason' => 'Coba IDOR klaim orang lain',
        ])->assertForbidden();

        // Admin tidak bisa memverifikasi user non-mitra lewat manipulasi ID pada endpoint verifikasi
        $this->actingAs($admin)->post(route('admin.mitra.verify', $picA))->assertForbidden();
    }

    /**
     * Validasi dimensi gambar dan pembersihan metadata EXIF/komentar via re-encode GD.
     */
    public function test_upload_gambar_memvalidasi_dimensi_dan_menghapus_metadata_exif(): void
    {
        Storage::fake('private');
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));
        $pic = User::factory()->pic()->create();

        // Gambar terlalu kecil (< 50x50 piksel) wajib ditolak validasi dimensi
        $tooSmall = UploadedFile::fake()->image('kecil.jpg', 20, 20);
        $this->actingAs($pic)
            ->from(route('pic.donations.create'))
            ->post(route('pic.donations.store'), [
                'menu_name' => 'Nasi Kecil',
                'portions' => 10,
                'item_type' => 'makanan_matang',
                'food_condition' => 'tersegel',
                'cooked_at' => '2026-12-01T09:30',
                'photo' => $tooSmall,
                'declaration_confirmed' => '1',
            ])
            ->assertSessionHasErrors('photo');

        // Buat JPEG valid lewat GD lalu sisipkan segmen komentar/metadata sebelum upload
        $img = imagecreatetruecolor(120, 90);
        ob_start();
        imagejpeg($img, null, 90);
        $rawJpeg = (string) ob_get_clean();
        unset($img);

        $secretMarker = 'EXIF-SECRET-GPS-DATA';
        $commentLen = strlen($secretMarker) + 2;
        $commentSegment = "\xFF\xFE".pack('n', $commentLen).$secretMarker;
        $jpegWithMetadata = substr($rawJpeg, 0, 2).$commentSegment.substr($rawJpeg, 2);
        $this->assertStringContainsString($secretMarker, $jpegWithMetadata);

        $uploadedWithExif = UploadedFile::fake()->createWithContent('foto-exif.jpg', $jpegWithMetadata);

        $this->actingAs($pic)
            ->post(route('pic.donations.store'), [
                'menu_name' => 'Nasi Bersih EXIF',
                'portions' => 20,
                'item_type' => 'makanan_matang',
                'food_condition' => 'tersegel',
                'cooked_at' => '2026-12-01T09:30',
                'photo' => $uploadedWithExif,
                'declaration_confirmed' => '1',
            ])
            ->assertRedirect(route('pic.donations.index'));

        $donasi = FoodDonation::query()->firstOrFail();
        $storedContent = Storage::disk('private')->get((string) $donasi->photo_path);

        // Hasil simpanan adalah gambar JPEG valid dan metadata sisipan telah terhapus oleh GD
        $this->assertNotFalse(@getimagesizefromstring($storedContent));
        $this->assertStringNotContainsString($secretMarker, $storedContent);
    }

    /**
     * Pengiriman parameter sensitif (role=admin, is_verified=1) tidak boleh mengubah hak akses via mass assignment.
     */
    public function test_mass_assignment_tidak_bisa_mengubah_role_atau_is_verified(): void
    {
        $userModel = new User;
        $this->assertNotContains('role', $userModel->getFillable());
        $this->assertNotContains('is_verified', $userModel->getFillable());

        // Pengujian langsung di lapisan Eloquent model
        $created = User::create([
            'name' => 'Pengguna Biasa',
            'email' => 'biasa@foodrescue.test',
            'password' => 'password',
            'role' => 'admin',
            'is_verified' => true,
        ]);
        $created->refresh();

        $this->assertSame('mitra', $created->role);
        $this->assertFalse((bool) $created->is_verified);

        // Pengujian mengirim field role=admin dan is_verified=1 lewat form login & aksi mitra
        $mitra = User::factory()->mitra('distribusi')->verified()->create([
            'email' => 'mitra.normal@foodrescue.test',
        ]);
        $pic = User::factory()->pic()->create();
        $donasi = FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addHours(2),
        ]);

        $this->post(route('login.attempt'), [
            'email' => 'mitra.normal@foodrescue.test',
            'password' => 'password',
            'role' => 'admin',
            'is_verified' => '1',
        ])->assertRedirect(route('mitra.dashboard'));

        $this->actingAs($mitra)->post(route('mitra.donations.claim', $donasi), [
            'role' => 'admin',
            'is_verified' => '1',
        ])->assertRedirect(route('mitra.claims.index'));

        $mitra->refresh();
        $this->assertSame('mitra', $mitra->role);

        $this->actingAs($pic)->post(route('pic.donations.store'), [
            'menu_name' => 'Menu Uji Mass Assignment',
            'portions' => 15,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => now()->subMinutes(15)->format('Y-m-d\TH:i'),
            'declaration_confirmed' => '1',
            'role' => 'admin',
            'is_verified' => '1',
        ])->assertRedirect(route('pic.donations.index'));

        $pic->refresh();
        $this->assertSame('pic', $pic->role);
    }
}
