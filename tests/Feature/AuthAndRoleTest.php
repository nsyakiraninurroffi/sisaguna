<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Halaman login dapat dibuka oleh tamu.
     */
    public function test_halaman_login_dapat_diakses_oleh_tamu(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Masuk ke SisaGuna');
        $response->assertSee('Sisa MBG, jadi guna.');
    }

    /**
     * Login berhasil untuk setiap role dan diarahkan ke dashboard masing-masing serta meregenerasi session.
     */
    public function test_login_benar_mengarahkan_sesuai_role_dan_meregenerasi_session(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Uji']);
        $pic = User::factory()->pic()->create(['name' => 'PIC Uji']);
        $mitra = User::factory()->mitra('distribusi')->verified()->create(['name' => 'Mitra Uji']);

        // Pastikan sesi dimulai terlebih dahulu untuk memverifikasi regenerasi ID session
        $this->get(route('login'));
        $sessionIdBefore = session()->getId();

        $adminResponse = $this->post(route('login.attempt'), [
            'email' => $admin->email,
            'password' => 'password',
        ]);
        $adminResponse->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertNotSame($sessionIdBefore, session()->getId());

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Admin Uji')
            ->assertSee('Admin');

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login.attempt'), [
            'email' => $pic->email,
            'password' => 'password',
        ])->assertRedirect(route('pic.dashboard'));
        $this->assertAuthenticatedAs($pic);

        $this->get(route('pic.dashboard'))
            ->assertOk()
            ->assertSee('PIC Uji')
            ->assertSee('PIC Sekolah');

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login.attempt'), [
            'email' => $mitra->email,
            'password' => 'password',
        ])->assertRedirect(route('mitra.dashboard'));
        $this->assertAuthenticatedAs($mitra);

        $this->get(route('mitra.dashboard'))
            ->assertOk()
            ->assertSee('Mitra Uji')
            ->assertSee('Mitra Distribusi');
    }

    /**
     * Logout menginvalidasi session dan memperbarui token CSRF.
     */
    public function test_logout_menginvalidasi_session_dan_meregenerasi_token_csrf(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user);
        $this->get(route('admin.dashboard'))->assertOk();

        $sessionBefore = session()->getId();
        $tokenBefore = csrf_token();

        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($sessionBefore, session()->getId());
        $this->assertNotSame($tokenBefore, csrf_token());
    }

    /**
     * Login dengan kata sandi salah gagal dan menampilkan pesan error berbahasa Indonesia.
     */
    public function test_login_salah_gagal_dengan_pesan_bahasa_indonesia(): void
    {
        $user = User::factory()->pic()->create();

        $response = $this->from(route('login'))->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'kata-sandi-salah',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan salah.',
        ]);
        $this->assertGuest();
    }

    /**
     * Validasi FormRequest login menolak input kosong dengan pesan berbahasa Indonesia.
     */
    public function test_validasi_form_login_menggunakan_bahasa_indonesia(): void
    {
        $response = $this->from(route('login'))->post(route('login.attempt'), [
            'email' => '',
            'password' => '',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'email' => 'Alamat email wajib diisi.',
            'password' => 'Kata sandi wajib diisi.',
        ]);
    }

    /**
     * Rate limit login memblokir setelah 5 percobaan gagal per menit per kombinasi email dan IP.
     */
    public function test_rate_limit_login_memblokir_setelah_lima_percobaan_gagal(): void
    {
        $user = User::factory()->admin()->create([
            'email' => 'ratelimit@foodrescue.test',
        ]);
        $otherUser = User::factory()->pic()->create([
            'email' => 'other@foodrescue.test',
        ]);

        // Lakukan 5 percobaan gagal dari kombinasi email dan IP yang sama
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->from(route('login'))->post(route('login.attempt'), [
                'email' => $user->email,
                'password' => 'salah',
            ]);

            $response->assertRedirect(route('login'));
            $response->assertSessionHasErrors('email');
        }

        // Percobaan ke-6 dalam 1 menit harus ditolak meskipun kata sandi benar
        $blockedResponse = $this->from(route('login'))->post(route('login.attempt'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $blockedResponse->assertRedirect(route('login'));
        $blockedResponse->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk',
            session('errors')->first('email')
        );
        $this->assertGuest();

        // Kombinasi IP berbeda untuk email yang sama tidak ikut terblokir
        $differentIpResponse = $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.2'])
            ->post(route('login.attempt'), [
                'email' => $user->email,
                'password' => 'password',
            ]);
        $differentIpResponse->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'));

        // Email lain dari IP awal juga tidak ikut terblokir
        $differentEmailResponse = $this->post(route('login.attempt'), [
            'email' => $otherUser->email,
            'password' => 'password',
        ]);
        $differentEmailResponse->assertRedirect(route('pic.dashboard'));
        $this->assertAuthenticatedAs($otherUser);
    }

    /**
     * Pengguna dengan role tidak sesuai menerima status 403 saat membuka dashboard role lain.
     */
    public function test_role_salah_mendapat_status_403(): void
    {
        $admin = User::factory()->admin()->create();
        $pic = User::factory()->pic()->create();
        $mitra = User::factory()->mitra()->verified()->create();

        // Tamu harus diarahkan ke login
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('pic.dashboard'))->assertRedirect(route('login'));
        $this->get(route('mitra.dashboard'))->assertRedirect(route('login'));

        // Admin tidak boleh membuka dashboard PIC dan Mitra
        $this->actingAs($admin)->get(route('pic.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('mitra.dashboard'))->assertForbidden();

        // PIC tidak boleh membuka dashboard Admin dan Mitra
        $this->actingAs($pic)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($pic)->get(route('mitra.dashboard'))->assertForbidden();

        // Mitra tidak boleh membuka dashboard Admin dan PIC
        $this->actingAs($mitra)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($mitra)->get(route('pic.dashboard'))->assertForbidden();
    }

    /**
     * Mitra yang belum diverifikasi hanya dapat melihat halaman menunggu verifikasi dan ditolak mengakses fitur klaim.
     */
    public function test_mitra_tidak_terverifikasi_hanya_melihat_menunggu_verifikasi_dan_tidak_bisa_klaim(): void
    {
        $unverifiedMitra = User::factory()->mitra('distribusi')->unverifiedMitra()->create([
            'name' => 'Mitra Baru',
        ]);
        $verifiedMitra = User::factory()->mitra('distribusi')->verified()->create([
            'name' => 'Mitra Sah',
        ]);

        // Daftarkan rute uji sementara untuk memastikan middleware verified.mitra menolak akses fitur klaim
        Route::middleware(['web', 'auth', 'role:mitra', 'verified.mitra'])
            ->get('/_test/klaim-akses', fn () => response('akses-klaim-diizinkan', 200));

        // Login tetap berhasil tetapi diarahkan ke halaman menunggu verifikasi admin
        $loginResponse = $this->post(route('login.attempt'), [
            'email' => $unverifiedMitra->email,
            'password' => 'password',
        ]);
        $loginResponse->assertRedirect(route('mitra.pending'));
        $this->assertAuthenticatedAs($unverifiedMitra);

        // Mengakses /mitra langsung diarahkan ke halaman menunggu verifikasi
        $this->get(route('mitra.dashboard'))->assertRedirect(route('mitra.pending'));
        $this->get(route('mitra.pending'))
            ->assertOk()
            ->assertSee('Menunggu verifikasi admin')
            ->assertSee('Mitra Baru');

        // Mitra belum terverifikasi ditolak oleh middleware dan Policy untuk fitur klaim
        $this->get('/_test/klaim-akses')->assertForbidden();
        $this->assertFalse(Gate::forUser($unverifiedMitra)->allows('viewAny', Claim::class));
        $this->assertFalse(Gate::forUser($unverifiedMitra)->allows('create', Claim::class));

        // Pembanding: mitra terverifikasi diizinkan oleh middleware dan Policy
        $this->actingAs($verifiedMitra)->get('/_test/klaim-akses')->assertOk();
        $this->assertTrue(Gate::forUser($verifiedMitra)->allows('viewAny', Claim::class));
        $this->assertTrue(Gate::forUser($verifiedMitra)->allows('create', Claim::class));
    }

    /**
     * Tamu dapat mengakses landing page di / (200), dan pengguna yang sudah login di / atau /login diarahkan sesuai role.
     */
    public function test_landing_page_publik_dan_pengguna_terautentikasi_diarahkan_sesuai_role(): void
    {
        // Tamu mendapat 200 di halaman landing publik (/) serta halaman login pindah ke /login
        $this->get('/')
            ->assertOk()
            ->assertSee('SisaGuna')
            ->assertSee('Sisa MBG, jadi guna.')
            ->assertSee('Masuk ke Aplikasi')
            ->assertSee('Gerbang Keamanan Pangan BGN')
            ->assertSee('Jalur Distribusi')
            ->assertSee('Jalur Daur Ulang');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke SisaGuna');

        $admin = User::factory()->admin()->create();
        $pic = User::factory()->pic()->create();
        $mitra = User::factory()->mitra('distribusi')->verified()->create();
        $mitraBaru = User::factory()->mitra('distribusi')->unverifiedMitra()->create();

        // Pengguna terautentikasi yang mengakses / atau /login diarahkan ke dashboard perannya
        $this->actingAs($admin)->get('/login')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get('/')->assertRedirect(route('admin.dashboard'));

        $this->actingAs($pic)->get('/login')->assertRedirect(route('pic.dashboard'));
        $this->actingAs($pic)->get('/')->assertRedirect(route('pic.dashboard'));

        $this->actingAs($mitra)->get('/login')->assertRedirect(route('mitra.dashboard'));
        $this->actingAs($mitra)->get('/')->assertRedirect(route('mitra.dashboard'));

        $this->actingAs($mitraBaru)->get('/login')->assertRedirect(route('mitra.pending'));
        $this->actingAs($mitraBaru)->get('/')->assertRedirect(route('mitra.pending'));
    }
}
