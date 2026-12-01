<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AdminDashboardAndReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        Cache::flush();

        parent::tearDown();
    }

    /**
     * Dashboard admin menampilkan kartu angka dampak, grafik mingguan, dan form ekspor CSV.
     */
    public function test_dashboard_admin_menampilkan_dampak_dan_grafik_mingguan(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Dampak']);

        FoodDonation::factory()->create([
            'portions' => 50,
            'route' => 'distribusi',
            'status' => 'selesai',
        ]);
        FoodDonation::factory()->daurUlang()->create([
            'portions' => 25,
            'status' => 'selesai',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard Dampak Food Rescue MBG')
            ->assertSee('50 porsi')
            ->assertSee('25 porsi')
            ->assertSee('100.0%')
            ->assertSee('Tren Porsi 8 Minggu Terakhir')
            ->assertSee('Ekspor Laporan CSV');
    }

    /**
     * Dashboard PIC menampilkan ringkasan donasi dan 5 donasi terbaru miliknya saja.
     */
    public function test_dashboard_pic_menampilkan_ringkasan_dan_lima_donasi_terbaru(): void
    {
        $pic = User::factory()->pic()->create();
        $picLain = User::factory()->pic()->create();

        // Buat 6 donasi berurutan untuk PIC ini
        $donasiLama = FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'menu_name' => 'Menu Paling Lama',
            'portions' => 10,
            'status' => 'tersedia',
            'created_at' => now()->subDays(6),
        ]);

        FoodDonation::factory()->count(5)->create([
            'pic_id' => $pic->id,
            'portions' => 20,
            'status' => 'selesai',
            'created_at' => now()->subHour(),
        ]);

        FoodDonation::factory()->create([
            'pic_id' => $picLain->id,
            'menu_name' => 'Menu PIC Lain',
            'portions' => 99,
        ]);

        $response = $this->actingAs($pic)->get(route('pic.dashboard'));

        $response->assertOk()
            ->assertSee('110')
            ->assertSee('5 Donasi Terbaru')
            ->assertDontSee('Menu Paling Lama')
            ->assertDontSee('Menu PIC Lain');

        $this->assertCount(5, $response->viewData('summary')['terbaru']);
        $this->assertNotNull($donasiLama->id);
    }

    /**
     * Dashboard mitra menampilkan jumlah klaim selesai, ditolak, dan menunggu miliknya.
     */
    public function test_dashboard_mitra_menampilkan_ringkasan_klaim(): void
    {
        $mitra = User::factory()->mitra('distribusi')->verified()->create();

        Claim::factory()->count(3)->create(['mitra_id' => $mitra->id, 'status' => 'selesai']);
        Claim::factory()->count(2)->create(['mitra_id' => $mitra->id, 'status' => 'menunggu']);
        Claim::factory()->count(1)->create(['mitra_id' => $mitra->id, 'status' => 'ditolak']);

        $response = $this->actingAs($mitra)->get(route('mitra.dashboard'));

        $response->assertOk()
            ->assertSee('Klaim Selesai')
            ->assertSee('Klaim Menunggu')
            ->assertSee('Klaim Ditolak');

        $summary = $response->viewData('summary');
        $this->assertSame(3, $summary['selesai']);
        $this->assertSame(2, $summary['menunggu']);
        $this->assertSame(1, $summary['ditolak']);
    }

    /**
     * Admin dapat mengekspor laporan CSV dengan BOM UTF-8, header lengkap, dan filter tanggal; non-admin mendapat 403.
     */
    public function test_admin_ekspor_csv_header_bom_filter_tanggal_dan_non_admin_403(): void
    {
        $admin = User::factory()->admin()->create();
        $pic = User::factory()->pic()->create(['organization_name' => 'SDN 1 Cianjur']);
        $mitra = User::factory()->mitra('distribusi')->verified()->create(['organization_name' => 'Yayasan Cianjur']);

        // Non-admin ditolak 403, tamu diarahkan ke login
        $this->get(route('admin.reports.export'))->assertRedirect(route('login'));
        $this->actingAs($pic)->get(route('admin.reports.export'))->assertForbidden();
        $this->actingAs($mitra)->get(route('admin.reports.export'))->assertForbidden();

        // Donasi dalam rentang tanggal
        $donasiMasuk = FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'menu_name' => 'Menu Dalam Rentang',
            'portions' => 35,
            'item_type' => 'makanan_matang',
            'route' => 'distribusi',
            'status' => 'selesai',
            'created_at' => Carbon::create(2026, 12, 2, 9, 0, 0, 'Asia/Jakarta'),
        ]);
        Claim::factory()->create([
            'food_donation_id' => $donasiMasuk->id,
            'mitra_id' => $mitra->id,
            'status' => 'selesai',
            'distance_km' => 1.25,
        ]);

        // Donasi di luar rentang tanggal
        FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'menu_name' => 'Menu Luar Rentang',
            'created_at' => Carbon::create(2026, 11, 20, 9, 0, 0, 'Asia/Jakarta'),
        ]);

        // Validasi tanggal akhir < tanggal mulai ditolak
        $this->actingAs($admin)
            ->from(route('admin.dashboard'))
            ->get(route('admin.reports.export', [
                'start_date' => '2026-12-05',
                'end_date' => '2026-12-01',
            ]))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('end_date');

        // Ekspor CSV dengan filter tanggal
        $response = $this->actingAs($admin)->get(route('admin.reports.export', [
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-03',
        ]));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));

        $content = $response->streamedContent();

        // Periksa BOM UTF-8 di awal konten CSV
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        // Periksa header kolom dan isi baris yang terfilter
        $this->assertStringContainsString('Tanggal,PIC,Menu,"Jenis Item",Porsi,Jalur,Status,Mitra,"Jarak (km)","Jam Matang / Tanggal Kedaluwarsa","Batas Aman"', $content);
        $this->assertStringContainsString('Menu Dalam Rentang', $content);
        $this->assertStringContainsString('SDN 1 Cianjur', $content);
        $this->assertStringContainsString('Yayasan Cianjur', $content);
        $this->assertStringContainsString('1.25', $content);
        $this->assertStringNotContainsString('Menu Luar Rentang', $content);
    }
}
