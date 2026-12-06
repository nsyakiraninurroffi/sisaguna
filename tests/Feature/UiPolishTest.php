<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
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

    /**
     * Tema liquid glass diterapkan di shell, kartu, toast, dialog konfirmasi, login, dan hero,
     * serta dipastikan TIDAK diterapkan pada tabel log admin maupun tabel mitra.
     */
    public function test_tema_liquid_glass_diterapkan_tepat_dan_tidak_pada_tabel_admin(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $this->assertNotFalse($css);
        $this->assertStringContainsString('--glass-bg:', $css);
        $this->assertStringContainsString('--glass-bg-strong:', $css);
        $this->assertStringContainsString('--glass-border:', $css);
        $this->assertStringContainsString('--glass-blur:', $css);
        $this->assertStringContainsString('160%', $css);
        $this->assertStringContainsString('linear-gradient(135deg', $css);
        $this->assertStringContainsString('body::before', $css);
        $this->assertStringContainsString('@supports not', $css);
        $this->assertStringContainsString('prefers-reduced-transparency: reduce', $css);
        $this->assertStringContainsString('prefers-contrast: more', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);

        // Landing & Login memakai kelas kaca tanpa menumpuk blur
        $this->get('/')
            ->assertOk()
            ->assertSee('glass-strong')
            ->assertSee('glass rounded-3xl');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('glass-strong')
            ->assertSee('glass glass-card p-6 sm:p-8', false)
            ->assertSee('glass-btn--primary', false);

        $admin = User::factory()->admin()->create();
        $pic = User::factory()->pic()->create();
        $mitra = User::factory()->mitra('distribusi')->verified()->create();

        $donasi = FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'status' => 'tersedia',
            'route' => 'distribusi',
            'safe_until' => now()->addHours(2),
        ]);

        ActivityLog::query()->create([
            'user_id' => $pic->id,
            'food_donation_id' => $donasi->id,
            'action' => 'donasi_dibuat',
            'description' => 'Log uji tabel admin',
        ]);

        // Admin dashboard: sidebar, topbar, bottom nav melayang, kapsul aktif, stat card, dialog konfirmasi, dan toast memakai kaca
        $this->actingAs($admin)
            ->withSession(['success' => 'Data berhasil disimpan.'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('id="desktop-sidebar"', false)
            ->assertSee('id="mobile-topbar"', false)
            ->assertSee('id="mobile-bottom-nav"', false)
            ->assertSee('rounded-full glass', false)
            ->assertSee('glass-pill', false)
            ->assertSee('id="sg-confirm-dialog"', false)
            ->assertSee('glass glass-card', false)
            ->assertSee('data-toast', false)
            ->assertSee('pointer-events-auto glass', false);

        // Daftar donasi mitra: kartu donasi memakai .glass card, atribut data-reachable, glass button, dan dua toggle switch
        $this->actingAs($mitra)
            ->get(route('mitra.donations.index'))
            ->assertOk()
            ->assertSee('glass glass-card glass-interactive', false)
            ->assertSee('data-reachable="true"', false)
            ->assertSee('glass-btn--primary', false)
            ->assertSee('Hanya yang sempat dijangkau')
            ->assertSee('Perbarui otomatis')
            ->assertSee('role="switch"', false);

        // Tabel log admin TIDAK boleh memakai kelas .glass
        $logsHtml = (string) $this->actingAs($admin)
            ->get(route('admin.logs.index'))
            ->assertOk()
            ->assertSee('id="admin-logs-table"', false)
            ->getContent();

        $this->assertTableHasNoGlassClass($logsHtml, 'admin-logs-table');

        // Tabel mitra admin juga TIDAK boleh memakai kelas .glass
        $mitraHtml = (string) $this->actingAs($admin)
            ->get(route('admin.mitra.index'))
            ->assertOk()
            ->assertSee('id="admin-mitra-table"', false)
            ->getContent();

        $this->assertTableHasNoGlassClass($mitraHtml, 'admin-mitra-table');

        // Pastikan file view tabel log & tabel mitra admin tidak mendefinisikan kelas glass pada kontennya
        $logsSource = (string) file_get_contents(resource_path('views/admin/logs/index.blade.php'));
        $mitraSource = (string) file_get_contents(resource_path('views/admin/mitra/index.blade.php'));
        $this->assertDoesNotMatchRegularExpression('/\bglass\b|\bglass-strong\b/', $logsSource);
        $this->assertDoesNotMatchRegularExpression('/\bglass\b|\bglass-strong\b/', $mitraSource);
    }

    /**
     * Komponen x-glass-toggle, x-button (glass & glass-primary), dan x-card memenuhi syarat aksesibilitas & atribut.
     */
    public function test_komponen_toggle_button_dan_card_liquid_glass_memenuhi_spesifikasi(): void
    {
        $toggleAktifHtml = Blade::render('<x-glass-toggle id="sw-on" name="sw_on" label="Filter Jangkauan" description="Keterangan filter" :checked="true" />');
        $this->assertStringContainsString('type="checkbox"', $toggleAktifHtml);
        $this->assertStringContainsString('role="switch"', $toggleAktifHtml);
        $this->assertStringContainsString('for="sw-on"', $toggleAktifHtml);
        $this->assertStringContainsString('aria-checked="true"', $toggleAktifHtml);
        $this->assertStringContainsString('Filter Jangkauan', $toggleAktifHtml);
        $this->assertStringContainsString('Keterangan filter', $toggleAktifHtml);
        $this->assertStringContainsString('Aktif', $toggleAktifHtml);

        $toggleNonaktifDisabledHtml = Blade::render('<x-glass-toggle id="sw-off" label="Filter Mati" :checked="false" :disabled="true" />');
        $this->assertStringContainsString('role="switch"', $toggleNonaktifDisabledHtml);
        $this->assertStringContainsString('aria-checked="false"', $toggleNonaktifDisabledHtml);
        $this->assertStringContainsString('disabled', $toggleNonaktifDisabledHtml);
        $this->assertStringContainsString('data-disabled="true"', $toggleNonaktifDisabledHtml);
        $this->assertStringContainsString('Nonaktif', $toggleNonaktifDisabledHtml);

        $glassButtonConfirmHtml = Blade::render('<x-button variant="glass" confirm="Yakin cabut akses?">Cabut</x-button>');
        $this->assertStringContainsString('glass-btn glass-btn--glass', $glassButtonConfirmHtml);
        $this->assertStringContainsString('data-confirm="Yakin cabut akses?"', $glassButtonConfirmHtml);
        $this->assertStringContainsString('data-submit-button', $glassButtonConfirmHtml);

        $glassPrimaryLinkHtml = Blade::render('<x-button variant="glass-primary" href="/pic/donasi/buat">Catat sisa MBG</x-button>');
        $this->assertStringContainsString('glass-btn glass-btn--primary', $glassPrimaryLinkHtml);
        $this->assertStringContainsString('href="/pic/donasi/buat"', $glassPrimaryLinkHtml);

        $glassCardHtml = Blade::render('<x-card variant="glass-strong" :interactive="true" padding="p-6">Konten Kaca</x-card>');
        $this->assertStringContainsString('glass-strong glass-card glass-interactive p-6', $glassCardHtml);
        $this->assertStringContainsString('Konten Kaca', $glassCardHtml);
    }

    /**
     * Halaman galeri /komponen hanya bisa diakses saat APP_ENV=local (200) dan mengembalikan 404 saat production.
     */
    public function test_halaman_galeri_komponen_hanya_tersedia_di_env_local(): void
    {
        $admin = User::factory()->admin()->create();

        // Di env production maupun testing harus mengembalikan 404
        app()->detectEnvironment(fn () => 'production');
        $this->actingAs($admin)->get('/komponen')->assertNotFound();

        // Di env local mengembalikan 200 dan menampilkan semua komponen tanpa terdaftar di navigasi
        app()->detectEnvironment(fn () => 'local');
        $this->actingAs($admin)
            ->get('/komponen')
            ->assertOk()
            ->assertSee('Galeri Komponen Liquid Glass')
            ->assertSee('glass-strong glass-card', false)
            ->assertSee('glass-interactive', false)
            ->assertSee('glass-btn--glass', false)
            ->assertSee('glass-btn--primary', false)
            ->assertSee('role="switch"', false)
            ->assertDontSee('href="'.url('/komponen').'"', false);
    }

    /**
     * Token motion, @view-transition di layout, atribut aksesibel dialog/toast,
     * serta markup stagger tidak menyembunyikan konten apabila JS tidak berjalan.
     */
    public function test_sistem_motion_view_transition_dialog_toast_dan_stagger_aman_tanpa_js(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));
        $appJs = (string) file_get_contents(resource_path('js/app.js'));
        $motionJs = (string) file_get_contents(resource_path('js/motion.js'));

        // Token durasi & easing resmi serta modul motion terpisah
        foreach (['--dur-instant: 100ms', '--dur-fast: 160ms', '--dur-base: 260ms', '--dur-slow: 420ms', '--ease-out:', '--ease-in-out:', '--ease-spring:'] as $token) {
            $this->assertStringContainsString($token, $css);
        }
        $this->assertStringContainsString("from './motion'", $appJs);
        $this->assertStringContainsString('IntersectionObserver', $motionJs);
        $this->assertStringContainsString('requestAnimationFrame', $motionJs);

        // Pastikan CSS statis tidak menyembunyikan elemen stagger/reveal/empty-svg bila JS gagal dimuat
        $this->assertStringNotContainsString('[data-stagger-item]', $css);
        $this->assertStringNotContainsString('[data-reveal]', $css);

        $admin = User::factory()->admin()->create();
        $pic = User::factory()->pic()->create();
        $mitra = User::factory()->mitra('distribusi')->verified()->create();

        $donasiUrgent = FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'status' => 'tersedia',
            'route' => 'distribusi',
            'safe_until' => now()->addMinutes(20),
        ]);

        // Layout memiliki @view-transition, atribut dialog konfirmasi yang benar, dan toast role="status" + tombol tutup
        $adminHtml = (string) $this->actingAs($admin)
            ->withSession(['success' => 'Perubahan tersimpan.'])
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('@view-transition', false)
            ->assertSee('navigation: auto', false)
            ->assertSee('sg-vt-sidebar', false)
            ->assertSee('sg-vt-bottom-nav', false)
            ->assertSee('sg-vt-page-title', false)
            ->assertSee('role="alertdialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('aria-labelledby="sg-confirm-title"', false)
            ->assertSee('aria-describedby="sg-confirm-message"', false)
            ->assertSee('role="status"', false)
            ->assertSee('data-toast-close', false)
            ->assertSee('data-toast-progress', false)
            ->assertSee('data-countup', false)
            ->assertSee('data-chart-bar', false)
            ->getContent();

        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($adminHtml);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        // Pastikan setiap elemen stagger tidak memiliki kelas opacity-0 atau hidden di DOM awal
        $staggerNodes = $xpath->query('//*[@data-stagger-item]');
        $this->assertNotFalse($staggerNodes);
        $this->assertGreaterThan(0, $staggerNodes->length);
        foreach ($staggerNodes as $node) {
            $classes = preg_split('/\s+/', trim((string) ($node->attributes?->getNamedItem('class')?->nodeValue ?? ''))) ?: [];
            $this->assertNotContains('opacity-0', $classes);
            $this->assertNotContains('hidden', $classes);
        }

        // Daftar donasi mitra (<30 menit): progress bar berdenyut, skeleton >150ms siap di DOM, dan view-transition-name unik kartu
        $this->actingAs($mitra)
            ->get(route('mitra.donations.index'))
            ->assertOk()
            ->assertSee('sg-pulse-urgent', false)
            ->assertSee('id="mitra-poll-skeleton"', false)
            ->assertSee('view-transition-name: donation-card-'.$donasiUrgent->id, false);

        // Riwayat klaim menunggu: bottom sheet mobile tersedia
        Claim::factory()->create([
            'food_donation_id' => $donasiUrgent->id,
            'mitra_id' => $mitra->id,
            'status' => 'menunggu',
        ]);

        $this->actingAs($mitra)
            ->get(route('mitra.claims.index'))
            ->assertOk()
            ->assertSee('id="sg-reject-sheet"', false)
            ->assertSee('sg-bottom-sheet', false)
            ->assertSee('data-open-reject-sheet', false);
    }

    /**
     * Memastikan elemen tabel dan pembungkus langsungnya tidak menggunakan kelas .glass atau .glass-strong.
     */
    private function assertTableHasNoGlassClass(string $html, string $tableId): void
    {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $tableNodes = $xpath->query(sprintf('//table[@id="%s"]', $tableId));
        $this->assertNotFalse($tableNodes);
        $this->assertSame(1, $tableNodes->length, "Tabel #{$tableId} harus ditemukan di HTML.");

        $current = $tableNodes->item(0);
        while ($current !== null && $current->nodeName !== 'main') {
            if ($current->attributes !== null) {
                $classAttr = (string) ($current->attributes->getNamedItem('class')?->nodeValue ?? '');
                $classes = preg_split('/\s+/', trim($classAttr)) ?: [];
                $this->assertNotContains('glass', $classes, "Elemen {$current->nodeName} pada tabel #{$tableId} tidak boleh memakai kelas .glass.");
                $this->assertNotContains('glass-strong', $classes, "Elemen {$current->nodeName} pada tabel #{$tableId} tidak boleh memakai kelas .glass-strong.");
            }
            $current = $current->parentNode;
        }
    }
}
