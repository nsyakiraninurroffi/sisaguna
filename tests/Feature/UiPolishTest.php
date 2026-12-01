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
     * Branding SisaGuna, lang="id", tombol lihat password, dan chip akun demo hanya tampil ketika APP_ENV=local.
     */
    public function test_branding_dan_akun_demo_hanya_tampil_di_env_local(): void
    {
        // Pada APP_ENV=testing, daftar akun demo tidak boleh tampil
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('SisaGuna')
            ->assertSee('Sisa MBG, jadi guna.')
            ->assertSee('data-password-toggle', false)
            ->assertDontSee('Akun Demo Lokal');

        // Simulasikan APP_ENV=local untuk memastikan chip akun demo interaktif tampil
        app()->detectEnvironment(fn () => 'local');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Akun Demo Lokal')
            ->assertSee('data-demo-email="admin@foodrescue.test"', false)
            ->assertSee('data-demo-email="pic@foodrescue.test"', false);
    }

    /**
     * App shell sidebar + bottom nav, form live preview PIC, kartu donasi progresif, dan dashboard terisi rapi.
     */
    public function test_komponen_aksesibilitas_navigasi_konfirmasi_dan_foto_lazy_di_halaman(): void
    {
        $admin = User::factory()->admin()->create();
        $pic = User::factory()->pic()->create();
        $mitra = User::factory()->mitra('distribusi')->verified()->create();
        $mitraBaru = User::factory()->mitra('distribusi')->unverifiedMitra()->create([
            'organization_name' => 'Panti Harapan Baru',
        ]);

        $donasi = FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'menu_name' => 'Nasi Goreng Sehat',
            'photo_path' => 'donations/contoh.jpg',
            'status' => 'tersedia',
            'route' => 'distribusi',
            'safe_until' => now()->addHours(2),
        ]);

        // Dashboard admin: panel perlu tindakan, kartu info BGN di sidebar, tanpa teks mentah "Role:" atau breadcrumb berulang
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('id="mobile-bottom-nav"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('Aturan 4 jam BGN')
            ->assertSee('Perlu Tindakan:')
            ->assertSee('Panti Harapan Baru')
            ->assertDontSee('Role:')
            ->assertDontSee('aria-label="Breadcrumb"', false);

        // Halaman kelola mitra admin: tombol cabut verifikasi berkonfirmasi + submit guard
        $this->actingAs($admin)
            ->get(route('admin.mitra.index'))
            ->assertOk()
            ->assertSee('id="mobile-bottom-nav"', false)
            ->assertSee('data-confirm=', false)
            ->assertSee('data-submit-button', false);

        // Dashboard & daftar donasi PIC: tiap baris punya tautan langsung ke detail, waktu relatif, dan tanpa "Role:"
        $this->actingAs($pic)
            ->get(route('pic.dashboard'))
            ->assertOk()
            ->assertSee('Catat sisa MBG')
            ->assertSee('PIC Sekolah')
            ->assertSee('href="'.route('pic.donations.show', $donasi).'"', false)
            ->assertSee('lalu')
            ->assertSee('js-countdown', false)
            ->assertDontSee('Role:')
            ->assertDontSee('aria-label="Breadcrumb"', false);

        $this->actingAs($pic)
            ->get(route('pic.donations.index'))
            ->assertOk()
            ->assertSee('href="'.route('pic.donations.show', $donasi).'"', false)
            ->assertSee('lalu')
            ->assertSee('js-progress-bar', false);

        // Donasi tersedia dengan sisa waktu < 30 menit menampilkan peringatan terpisah di atas daftar
        FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'menu_name' => 'Menu Hampir Habis',
            'status' => 'tersedia',
            'route' => 'distribusi',
            'safe_until' => now()->addMinutes(15),
        ]);

        $this->actingAs($pic)
            ->get(route('pic.dashboard'))
            ->assertOk()
            ->assertSee('Perlu tindakan segera')
            ->assertSee('Menu Hampir Habis');

        $this->actingAs($pic)
            ->get(route('pic.donations.index'))
            ->assertOk()
            ->assertSee('Perlu tindakan segera')
            ->assertSee('Menu Hampir Habis');

        $this->actingAs($pic)
            ->get(route('pic.donations.create'))
            ->assertOk()
            ->assertSee('id="pic-donation-form"', false)
            ->assertSee('id="live-route-preview"', false)
            ->assertSee('1 jam lalu')
            ->assertSee('data-portion-step', false);

        // Detail donasi PIC: gambar pakai loading="lazy", alt, route foto private, dan aspect-video
        $this->actingAs($pic)
            ->get(route('pic.donations.show', $donasi))
            ->assertOk()
            ->assertSee('loading="lazy"', false)
            ->assertSee('alt="Foto makanan Nasi Goreng Sehat"', false)
            ->assertSee(route('donations.photo', $donasi), false)
            ->assertSee('aspect-video', false)
            ->assertSee('js-progress-bar', false);

        // Dashboard & daftar donasi mitra: donasi terdekat di atas, bar progres waktu, submit guard
        $this->actingAs($mitra)
            ->get(route('mitra.dashboard'))
            ->assertOk()
            ->assertSee('Donasi Terdekat untuk Anda')
            ->assertSee('Status Klaim Aktif')
            ->assertSee('Nasi Goreng Sehat');

        $this->actingAs($mitra)
            ->get(route('mitra.donations.index'))
            ->assertOk()
            ->assertSee('js-countdown', false)
            ->assertSee('js-progress-bar', false)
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
