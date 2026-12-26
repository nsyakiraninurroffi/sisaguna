<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class UiPolishTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Hero beranda memuat kata seret "SisaGuna": setiap huruf menjadi span tanpa spasi di antaranya,
     * dan pembaca layar tetap mendapat teks utuh (tampilan hurufnya disembunyikan dari aksesibilitas).
     */
    public function test_hero_beranda_memuat_kata_seret_yang_ramah_aksesibilitas(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('data-draggable-word', $html);
        $this->assertStringContainsString('<span class="dw-sr-only">SisaGuna</span>', $html);
        $this->assertMatchesRegularExpression('/aria-hidden="true">\s*<div class="dw-word is-static" data-dw-word>/', $html);
        // 8 huruf, tanpa spasi atau baris baru di antara span agar tidak muncul celah
        $this->assertStringContainsString(
            '<span data-dw-char="1">S</span><span data-dw-char="1">i</span><span data-dw-char="1">s</span><span data-dw-char="1">a</span>',
            $html
        );
        $this->assertSame(8, substr_count($html, 'data-dw-char="1"'));
        $this->assertStringContainsString('<span data-dw-char="1" class="dw-last-tilt">a</span>', $html);
    }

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
            ->assertSee('data-liquid-tabbar', false)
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
            ->assertSee('data-liquid-tabbar', false)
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

    /**
     * Lapisan blur (backdrop-filter) hanya dipakai pada panel shell: header, bar tab, toast, dialog, dan panel hero.
     * Kartu isi memakai kaca tanpa blur supaya daftar panjang tetap lancar.
     */
    public function test_lapisan_blur_dibatasi_pada_panel_shell(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));
        $this->assertStringContainsString('prefers-reduced-transparency: reduce', $css);
        $this->assertStringContainsString('prefers-contrast: more', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);

        // Beranda dan login: lapisan blur dibatasi maksimal 4 agar tetap ringan di ponsel
        $this->assertLessThanOrEqual(4, $this->jumlahElemenKaca((string) $this->get('/')->assertOk()->getContent()));
        $this->assertLessThanOrEqual(4, $this->jumlahElemenKaca((string) $this->get(route('login'))->assertOk()->getContent()));

        $admin = User::factory()->admin()->create();
        $pic = User::factory()->pic()->create();
        $mitra = User::factory()->mitra('distribusi')->verified()->create();

        FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'status' => 'tersedia',
            'route' => 'distribusi',
            'safe_until' => now()->addHours(2),
        ]);

        // Dengan toast: hanya toast, navigasi bawah, dan dialog konfirmasi
        $adminHtml = (string) $this->actingAs($admin)
            ->withSession(['success' => 'Data berhasil disimpan.'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-liquid-tabbar', false)
            ->assertSee('id="sg-confirm-dialog"', false)
            ->getContent();

        // Header + bar tab + toast = 3 lapisan blur yang terlihat bersamaan (dialog tertutup tidak dihitung)
        $this->assertSame(3, $this->jumlahElemenKaca($adminHtml));

        $this->actingAs($mitra)
            ->get(route('mitra.donations.index'))
            ->assertOk()
            ->assertSee('data-reachable="true"', false)
            ->assertSee('Hanya yang sempat dijangkau')
            ->assertSee('Perbarui otomatis')
            ->assertSee('role="switch"', false);
    }

    /**
     * Komponen x-toggle, x-button, dan x-card memenuhi syarat aksesibilitas dan atribut.
     */
    public function test_komponen_toggle_button_dan_card_memenuhi_spesifikasi(): void
    {
        $toggleAktifHtml = Blade::render('<x-toggle id="sw-on" name="sw_on" label="Filter Jangkauan" description="Keterangan filter" :checked="true" />');
        $this->assertStringContainsString('type="checkbox"', $toggleAktifHtml);
        $this->assertStringContainsString('role="switch"', $toggleAktifHtml);
        $this->assertStringContainsString('for="sw-on"', $toggleAktifHtml);
        $this->assertStringContainsString('aria-checked="true"', $toggleAktifHtml);
        $this->assertStringContainsString('Keterangan filter', $toggleAktifHtml);

        $toggleMatiHtml = Blade::render('<x-toggle id="sw-off" label="Filter Mati" :checked="false" :disabled="true" />');
        $this->assertStringContainsString('aria-checked="false"', $toggleMatiHtml);
        $this->assertStringContainsString('data-disabled="true"', $toggleMatiHtml);
        $this->assertStringContainsString('Nonaktif', $toggleMatiHtml);

        $tombolHtml = Blade::render('<x-button variant="secondary" confirm="Yakin cabut akses?">Cabut</x-button>');
        $this->assertStringContainsString('sg-btn-tactile', $tombolHtml);
        $this->assertStringContainsString('data-confirm="Yakin cabut akses?"', $tombolHtml);
        $this->assertStringContainsString('data-submit-button', $tombolHtml);

        $tautanHtml = Blade::render('<x-button href="/pic/donasi/buat">Catat sisa MBG</x-button>');
        $this->assertStringContainsString('href="/pic/donasi/buat"', $tautanHtml);

        $kartuHtml = Blade::render('<x-card padding="p-6">Konten</x-card>');
        $this->assertStringContainsString('glass-card', $kartuHtml);
        $this->assertStringNotContainsString('backdrop', $kartuHtml);
    }

    /**
     * Transisi halaman, dialog, dan toast tetap aksesibel; konten tidak bergantung pada JavaScript untuk tampil.
     */
    public function test_motion_terbatas_dan_dialog_toast_aksesibel(): void
    {
        $motionJs = (string) file_get_contents(resource_path('js/motion.js'));
        $this->assertStringNotContainsString('IntersectionObserver', $motionJs);
        $this->assertStringNotContainsString('data-stagger', $motionJs);

        $admin = User::factory()->admin()->create();
        $pic = User::factory()->pic()->create();
        $mitra = User::factory()->mitra('distribusi')->verified()->create();

        $donasi = FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'status' => 'tersedia',
            'route' => 'distribusi',
            'safe_until' => now()->addMinutes(20),
        ]);

        $this->actingAs($admin)
            ->withSession(['success' => 'Perubahan tersimpan.'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('@view-transition', false)
            ->assertSee('role="alertdialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('aria-labelledby="sg-confirm-title"', false)
            ->assertSee('aria-describedby="sg-confirm-message"', false)
            ->assertSee('role="status"', false)
            ->assertSee('data-toast-close', false)
            ->assertSee('data-toast-progress', false)
            // Angka dampak menghitung naik saat terlihat (dimatikan JS bila gerakan dikurangi)
            ->assertSee('data-countup', false)
            ->assertSee('data-gauge', false)
            ->assertSee('data-chart-readout', false);

        Claim::factory()->create([
            'food_donation_id' => $donasi->id,
            'mitra_id' => $mitra->id,
            'status' => 'menunggu',
        ]);

        $this->actingAs($mitra)
            ->get(route('mitra.claims.index'))
            ->assertOk()
            ->assertSee('id="sg-reject-sheet"', false)
            ->assertSee('data-open-reject-sheet', false);
    }

    private function jumlahElemenKaca(string $html): int
    {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();

        $nodes = (new DOMXPath($dom))->query('//*[contains(concat(" ", normalize-space(@class), " "), " glass ") and not(ancestor-or-self::dialog)]');

        return $nodes === false ? -1 : $nodes->length;
    }
}
