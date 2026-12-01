<?php

namespace Tests\Unit;

use App\Models\FoodDonation;
use App\Services\FoodSafetyService;
use Carbon\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

class FoodSafetyServiceTest extends TestCase
{
    private FoodSafetyService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new FoodSafetyService;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * Menghitung batas aman untuk makanan_matang (+240 menit) dan kemasan (akhir hari expiryDate).
     */
    public function test_hitung_batas_aman_makanan_matang_dan_kemasan(): void
    {
        $cookedAt = Carbon::create(2026, 12, 1, 8, 0, 0, 'Asia/Jakarta');

        $batasMatang = $this->service->hitungBatasAman('makanan_matang', $cookedAt);
        $this->assertSame('2026-12-01 12:00:00', $batasMatang->format('Y-m-d H:i:s'));

        // Pastikan objek waktu asli tidak ikut termutasi
        $this->assertSame('2026-12-01 08:00:00', $cookedAt->format('Y-m-d H:i:s'));

        $batasKemasan = $this->service->hitungBatasAman('kemasan', null, '2026-12-05');
        $this->assertSame('2026-12-05 23:59:59', $batasKemasan->format('Y-m-d H:i:s'));
    }

    /**
     * Tiga skenario batas waktu BGN: belum 4 jam & tersegel => distribusi; tepat 240 menit; lewat batas => daur_ulang.
     */
    public function test_tiga_skenario_batas_empat_jam_makanan_matang(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 12, 0, 0, 'Asia/Jakarta'));

        // Skenario 1: belum 4 jam (matang 09:00 -> safe_until 13:00) dan tersegel => distribusi
        $belumBatas = $this->service->hitungBatasAman('makanan_matang', '2026-12-01 09:00:00');
        $this->assertSame('distribusi', $this->service->tentukanJalur('tersegel', $belumBatas));
        $this->assertSame(60, $this->service->sisaMenit($belumBatas));

        // Skenario 2: tepat di batas 240 menit (matang 08:00 -> safe_until 12:00) dan tersegel => distribusi, sisa 0
        $tepatBatas = $this->service->hitungBatasAman('makanan_matang', '2026-12-01 08:00:00');
        $this->assertSame('distribusi', $this->service->tentukanJalur('tersegel', $tepatBatas));
        $this->assertSame(0, $this->service->sisaMenit($tepatBatas));

        // Skenario 3: lewat batas (matang 07:59:59 -> safe_until 11:59:59) => daur_ulang, sisa minimal 0
        $lewatBatas = $this->service->hitungBatasAman('makanan_matang', '2026-12-01 07:59:59');
        $this->assertSame('daur_ulang', $this->service->tentukanJalur('tersegel', $lewatBatas));
        $this->assertSame(0, $this->service->sisaMenit($lewatBatas));
        $this->assertSame('Lewat 4 jam sejak matang', $this->service->alasanJalur('tersegel', $lewatBatas));
    }

    /**
     * Kondisi dibuka atau disajikan langsung masuk daur_ulang walaupun belum lewat 4 jam sejak matang.
     */
    public function test_kondisi_dibuka_dan_disajikan_otomatis_daur_ulang_walau_belum_lewat_batas(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 8, 30, 0, 'Asia/Jakarta'));
        $safeUntil = $this->service->hitungBatasAman('makanan_matang', '2026-12-01 08:00:00');

        $this->assertSame(210, $this->service->sisaMenit($safeUntil));

        $this->assertSame('daur_ulang', $this->service->tentukanJalur('dibuka', $safeUntil));
        $this->assertSame('Ompreng sudah dibuka', $this->service->alasanJalur('dibuka', $safeUntil));

        $this->assertSame('daur_ulang', $this->service->tentukanJalur('disajikan', $safeUntil));
        $this->assertStringContainsString('disajikan', $this->service->alasanJalur('disajikan', $safeUntil));
    }

    /**
     * Kemasan memakai expiry_date (endOfDay) dan aturan kondisi tersegel.
     */
    public function test_kemasan_memakai_expiry_date_end_of_day(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 15, 0, 0, 'Asia/Jakarta'));

        $masihBerlaku = $this->service->hitungBatasAman('kemasan', null, '2026-12-01');
        $this->assertSame('2026-12-01 23:59:59', $masihBerlaku->format('Y-m-d H:i:s'));
        $this->assertSame('distribusi', $this->service->tentukanJalur('tersegel', $masihBerlaku));
        $this->assertSame('daur_ulang', $this->service->tentukanJalur('dibuka', $masihBerlaku));

        $sudahKedaluwarsa = $this->service->hitungBatasAman('kemasan', null, '2026-11-30');
        $this->assertSame('daur_ulang', $this->service->tentukanJalur('tersegel', $sudahKedaluwarsa));
        $this->assertSame(0, $this->service->sisaMenit($sudahKedaluwarsa));
        $this->assertSame('Melewati tanggal kedaluwarsa', $this->service->alasanJalur('tersegel', $sudahKedaluwarsa, 'kemasan'));
    }

    /**
     * Input tidak valid pada hitungBatasAman melempar InvalidArgumentException.
     */
    public function test_hitung_batas_aman_menolak_input_tidak_valid(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->hitungBatasAman('tidak_valid', now());
    }

    /**
     * Method terpusat batasWaktuAmbil memakai safe_until untuk distribusi dan created_at + 24 jam untuk daur_ulang.
     */
    public function test_batas_waktu_ambil_terpusat_per_jalur(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 12, 0, 0, 'Asia/Jakarta'));

        $donasiDistribusi = new FoodDonation([
            'route' => 'distribusi',
            'safe_until' => Carbon::create(2026, 12, 1, 14, 0, 0, 'Asia/Jakarta'),
        ]);
        $donasiDistribusi->created_at = Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta');
        $this->assertSame('2026-12-01 14:00:00', $this->service->batasWaktuAmbil($donasiDistribusi)->format('Y-m-d H:i:s'));
        $this->assertFalse($this->service->sudahLewatBatasAmbil($donasiDistribusi));

        // Jalur daur_ulang walau safe_until sudah lewat tetap memakai created_at + 24 jam
        $donasiDaurUlang = new FoodDonation([
            'route' => 'daur_ulang',
            'safe_until' => Carbon::create(2026, 12, 1, 9, 0, 0, 'Asia/Jakarta'),
        ]);
        $donasiDaurUlang->created_at = Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta');
        $this->assertSame('2026-12-02 10:00:00', $this->service->batasWaktuAmbil($donasiDaurUlang)->format('Y-m-d H:i:s'));
        $this->assertFalse($this->service->sudahLewatBatasAmbil($donasiDaurUlang));
        $this->assertSame(1320, $this->service->sisaMenitAmbil($donasiDaurUlang));
    }

    /**
     * Estimasi tempuh dan pengecekan bisaDijangkau membedakan kondisi terjangkau, tepat di batas, dan tidak terjangkau.
     */
    public function test_estimasi_tempuh_dan_bisa_dijangkau(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));

        $this->assertSame(0, $this->service->estimasiTempuhMenit(0.0));
        $this->assertSame(30, $this->service->estimasiTempuhMenit(12.5));
        $this->assertSame(60, $this->service->estimasiTempuhMenit(25.0));

        // Tersisa tepat 30 menit untuk donasi distribusi
        $donasiDistribusi = new FoodDonation([
            'route' => 'distribusi',
            'safe_until' => Carbon::create(2026, 12, 1, 10, 30, 0, 'Asia/Jakarta'),
        ]);

        // Terjangkau (10 km => 24 menit <= 30 menit)
        $this->assertTrue($this->service->bisaDijangkau($donasiDistribusi, 10.0));

        // Tepat di batas (12.5 km => 30 menit <= 30 menit)
        $this->assertTrue($this->service->bisaDijangkau($donasiDistribusi, 12.5));

        // Tidak terjangkau (13.0 km => 32 menit > 30 menit)
        $this->assertFalse($this->service->bisaDijangkau($donasiDistribusi, 13.0));

        // Tanpa koordinat namun belum kedaluwarsa tetap dianggap tersedia
        $this->assertTrue($this->service->bisaDijangkau($donasiDistribusi, null));

        // Jalur daur_ulang memakai jendela 24 jam sejak created_at (tersisa 30 menit)
        $donasiDaurUlang = new FoodDonation([
            'route' => 'daur_ulang',
            'safe_until' => Carbon::create(2026, 11, 30, 8, 0, 0, 'Asia/Jakarta'),
        ]);
        $donasiDaurUlang->created_at = Carbon::create(2026, 11, 30, 10, 30, 0, 'Asia/Jakarta');

        $this->assertTrue($this->service->bisaDijangkau($donasiDaurUlang, 12.5));
        $this->assertFalse($this->service->bisaDijangkau($donasiDaurUlang, 13.0));
    }
}
