<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiPolishTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Branding SisaGuna, lang="id", dan akun demo hanya tampil ketika APP_ENV=local.
     */
    public function test_branding_dan_akun_demo_hanya_tampil_di_env_local(): void
    {
        // Pada APP_ENV=testing, daftar akun demo tidak boleh tampil
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('SisaGuna')
            ->assertSee('Sisa MBG, jadi guna.')
            ->assertDontSee('Akun Demo Lokal');

        // Simulasikan APP_ENV=local untuk memastikan daftar akun demo tampil
        app()->detectEnvironment(fn () => 'local');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Akun Demo Lokal')
            ->assertSee('admin@foodrescue.test')
            ->assertSee('pic@foodrescue.test');
    }

    /**
     * Navbar memiliki tombol hamburger aksesibel, menu aktif, atribut konfirmasi, dan foto lazy loading.
     */
    public function test_komponen_aksesibilitas_hamburger_konfirmasi_dan_foto_lazy_di_halaman(): void
    {
        $admin = User::factory()->admin()->create();
        $pic = User::factory()->pic()->create();
        $mitra = User::factory()->mitra('distribusi')->verified()->create();
        $mitraBaru = User::factory()->mitra('distribusi')->unverifiedMitra()->create();

        $donasi = FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'menu_name' => 'Nasi Goreng Sehat',
            'photo_path' => 'donations/contoh.jpg',
            'status' => 'tersedia',
            'route' => 'distribusi',
            'safe_until' => now()->addHours(2),
        ]);

        // Halaman admin: navbar hamburger + menu aktif + tombol Cabut Verifikasi berkonfirmasi
        $this->actingAs($admin)
            ->get(route('admin.mitra.index'))
            ->assertOk()
            ->assertSee('id="nav-toggle"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('data-confirm=', false)
            ->assertSee('data-submit-button', false);

        // Detail donasi PIC: gambar pakai loading="lazy", alt, dan aspect-video
        $this->actingAs($pic)
            ->get(route('pic.donations.show', $donasi))
            ->assertOk()
            ->assertSee('loading="lazy"', false)
            ->assertSee('alt="Foto makanan Nasi Goreng Sehat"', false)
            ->assertSee('aspect-video', false);

        // Halaman mitra: daftar donasi tersedia & riwayat klaim memiliki tombol submit guard + konfirmasi tolak
        $this->actingAs($mitra)
            ->get(route('mitra.donations.index'))
            ->assertOk()
            ->assertSee('js-countdown', false)
            ->assertSee('data-submit-button', false);

        Claim::factory()->create([
            'food_donation_id' => $donasi->id,
            'mitra_id' => $mitra->id,
            'status' => 'menunggu',
        ]);

        $this->actingAs($mitra)
            ->get(route('mitra.claims.index'))
            ->assertOk()
            ->assertSee('data-confirm=', false);

        // Pastikan mitra belum terverifikasi tetap melihat halaman menunggu verifikasi yang rapi
        $this->actingAs($mitraBaru)
            ->get(route('mitra.pending'))
            ->assertOk()
            ->assertSee('Menunggu verifikasi admin');
    }
}
