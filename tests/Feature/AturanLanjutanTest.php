<?php

namespace Tests\Feature;

use App\Models\Claim;
use App\Models\FoodDonation;
use App\Models\User;
use App\Services\AdminService;
use App\Services\ClaimService;
use App\Services\DonationService;
use App\Services\FoodSafetyService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AturanLanjutanTest extends TestCase
{
    use RefreshDatabase;

    private User $pic;

    private User $mitra;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        $this->pic = User::where('email', 'pic@foodrescue.test')->firstOrFail();
        $this->mitra = User::where('email', 'distribusi1@foodrescue.test')->firstOrFail();
        $this->admin = User::where('email', 'admin@foodrescue.test')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function buatDonasi(string $menu = 'Nasi Uji'): FoodDonation
    {
        return app(DonationService::class)->buat($this->pic, [
            'menu_name' => $menu,
            'portions' => 5,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => now()->subMinutes(30),
            'declaration_confirmed' => true,
        ]);
    }

    private function klaim(FoodDonation $donasi): Claim
    {
        return app(ClaimService::class)->klaim($this->mitra, $donasi);
    }

    public function test_serah_terima_setelah_batas_waktu_ditolak_walau_scheduler_belum_berjalan(): void
    {
        $donasi = $this->buatDonasi();
        $klaim = $this->klaim($donasi);

        Carbon::setTestNow(now()->addHours(5));

        try {
            app(ClaimService::class)->selesaikan($this->mitra, $klaim);
            $this->fail('Serah terima lewat batas waktu seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('claim', $exception->errors());
        }

        $this->assertSame('kedaluwarsa', $donasi->fresh()->status);
        $this->assertSame('dibatalkan', $klaim->fresh()->status);
    }

    public function test_alasan_jalur_menyebut_pengalihan_setelah_ditolak(): void
    {
        $donasi = $this->buatDonasi();
        app(ClaimService::class)->tolak($this->mitra, $this->klaim($donasi), 'Bau asam');

        $this->assertStringContainsString(
            'Dialihkan ke daur ulang',
            app(FoodSafetyService::class)->alasanJalurDonasi($donasi->fresh())
        );
    }

    public function test_alasan_jalur_dinilai_saat_dicatat_bukan_saat_halaman_dibuka(): void
    {
        $donasi = $this->buatDonasi();

        Carbon::setTestNow(now()->addDays(2));

        $this->assertStringContainsString(
            'masih tersegel',
            app(FoodSafetyService::class)->alasanJalurDonasi($donasi->fresh())
        );
    }

    public function test_cabut_verifikasi_membatalkan_klaim_dan_membuka_kembali_donasi(): void
    {
        $donasi = $this->buatDonasi();
        $klaim = $this->klaim($donasi);

        app(AdminService::class)->cabutVerifikasiMitra($this->admin, $this->mitra);

        $this->assertSame('dibatalkan', $klaim->fresh()->status);
        $this->assertSame('tersedia', $donasi->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'food_donation_id' => $donasi->id,
            'action' => 'klaim_dibatalkan',
        ]);
    }

    public function test_ekspor_csv_menetralkan_teks_yang_diawali_rumus(): void
    {
        $this->buatDonasi('=HYPERLINK("http://contoh","klik")');

        $csv = $this->actingAs($this->admin)->get(route('admin.reports.export'))->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertDoesNotMatchRegularExpression('/,"?=HYPERLINK/', $csv);
    }

    public function test_login_tidak_pernah_membuat_cookie_ingat_saya(): void
    {
        $response = $this->post(route('login.attempt'), [
            'email' => $this->pic->email,
            'password' => 'password',
            'remember' => '1',
        ]);

        $namaCookie = array_map(fn ($cookie) => $cookie->getName(), $response->headers->getCookies());

        $this->assertEmpty(array_filter($namaCookie, fn (string $nama): bool => str_starts_with($nama, 'remember_')));
    }

    public function test_peringatan_mendesak_pic_tidak_terbatas_pada_lima_donasi_terbaru(): void
    {
        FoodDonation::query()->where('pic_id', $this->pic->id)->delete();
        $lama = $this->buatDonasi('Menu Hampir Habis');
        $lama->forceFill(['safe_until' => now()->addMinutes(10), 'created_at' => now()->subHours(3)])->save();

        foreach (range(1, 6) as $urutan) {
            $this->buatDonasi("Menu Baru {$urutan}");
        }

        $mendesak = app(DonationService::class)->donasiMendesakPic($this->pic);

        $this->assertSame(['Menu Hampir Habis'], $mendesak->pluck('menu_name')->all());
    }

    public function test_pesan_validasi_dan_halaman_galat_berbahasa_indonesia(): void
    {
        $this->assertSame(
            'Kolom jumlah porsi harus berupa angka bulat.',
            validator(['portions' => 'x'], ['portions' => 'integer'])->errors()->first()
        );

        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');
    }
}
