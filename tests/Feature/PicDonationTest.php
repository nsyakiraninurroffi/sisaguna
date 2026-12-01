<?php

namespace Tests\Feature;

use App\Models\FoodDonation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PicDonationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * PIC dapat membuka form input donasi baru dan melihat empty state saat belum ada donasi.
     */
    public function test_pic_dapat_membuka_form_dan_melihat_empty_state_daftar(): void
    {
        $pic = User::factory()->pic()->create();

        $this->actingAs($pic)
            ->get(route('pic.donations.create'))
            ->assertOk()
            ->assertSee('Jam Matang (lihat label ompreng)')
            ->assertSee('Makanan Matang')
            ->assertSee('Kemasan')
            ->assertSee('Tanggal Kedaluwarsa')
            ->assertSee('Makanan disimpan tertutup, suhu ruang, dan belum melewati batas waktu.');

        $this->actingAs($pic)
            ->get(route('pic.donations.index'))
            ->assertOk()
            ->assertSee('Belum ada donasi makanan');
    }

    /**
     * Mitra dan Admin tidak boleh mengakses rute input maupun daftar donasi PIC (403).
     */
    public function test_mitra_dan_admin_ditolak_403_mengakses_fitur_input_donasi_pic(): void
    {
        $mitra = User::factory()->mitra('distribusi')->verified()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($mitra)->get(route('pic.donations.create'))->assertForbidden();
        $this->actingAs($mitra)->get(route('pic.donations.index'))->assertForbidden();
        $this->actingAs($mitra)->post(route('pic.donations.store'), [])->assertForbidden();

        $this->actingAs($admin)->get(route('pic.donations.create'))->assertForbidden();
        $this->actingAs($admin)->post(route('pic.donations.store'), [])->assertForbidden();
    }

    /**
     * Makanan matang tersegel belum 4 jam masuk jalur distribusi, tercatat di log, dan detail tampil lengkap.
     */
    public function test_pic_berhasil_input_makanan_matang_tersegel_belum_empat_jam_jalur_distribusi(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));
        $pic = User::factory()->pic()->create(['name' => 'PIC SDN 1']);

        $response = $this->actingAs($pic)->post(route('pic.donations.store'), [
            'menu_name' => 'Nasi Ayam Goreng & Tumis Buncis',
            'portions' => 45,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => '2026-12-01T09:00',
            'notes' => 'Disimpan dalam ompreng tertutup.',
            'declaration_confirmed' => '1',
        ]);

        $response->assertRedirect(route('pic.donations.index'));
        $response->assertSessionHas('success');
        $this->assertStringContainsString('jalur distribusi', session('success'));
        $this->assertStringContainsString('01/12/2026 13:00 WIB', session('success'));
        $this->assertStringContainsString('180 menit', session('success'));

        $donation = FoodDonation::query()->firstOrFail();

        $this->assertSame($pic->id, $donation->pic_id);
        $this->assertSame('makanan_matang', $donation->item_type);
        $this->assertSame('distribusi', $donation->route);
        $this->assertSame('tersedia', $donation->status);
        $this->assertTrue($donation->declaration_confirmed);
        $this->assertSame('2026-12-01 09:00:00', $donation->cooked_at->format('Y-m-d H:i:s'));
        $this->assertNull($donation->expiry_date);
        $this->assertSame('2026-12-01 13:00:00', $donation->safe_until->format('Y-m-d H:i:s'));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $pic->id,
            'food_donation_id' => $donation->id,
            'action' => 'donasi_dibuat',
        ]);

        // Halaman detail menampilkan jalur, alasan, batas aman, dan hitung mundur sisa waktu
        $this->actingAs($pic)
            ->get(route('pic.donations.show', $donation))
            ->assertOk()
            ->assertSee('Distribusi')
            ->assertSee('Ompreng masih tersegel dan belum lewat 4 jam sejak matang')
            ->assertSee('01/12/2026 13:00 WIB')
            ->assertSee('180 menit')
            ->assertSee('countdown-sisa', false);
    }

    /**
     * Makanan matang lewat 4 jam otomatis masuk jalur daur_ulang tanpa wajib pernyataan.
     */
    public function test_makanan_matang_lewat_empat_jam_otomatis_daur_ulang_tanpa_pernyataan(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 13, 0, 0, 'Asia/Jakarta'));
        $pic = User::factory()->pic()->create();

        // Matang pukul 08:00 (batas 240 menit -> 12:00, sudah lewat 1 jam pada 13:00)
        $response = $this->actingAs($pic)->post(route('pic.donations.store'), [
            'menu_name' => 'Nasi Ikan Fillet',
            'portions' => 20,
            'item_type' => 'makanan_matang',
            'food_condition' => 'tersegel',
            'cooked_at' => '2026-12-01T08:00',
        ]);

        $response->assertRedirect(route('pic.donations.index'));
        $response->assertSessionHas('success');
        $this->assertStringContainsString('jalur daur ulang', session('success'));
        $this->assertStringContainsString('Lewat 4 jam sejak matang', session('success'));

        $donation = FoodDonation::query()->firstOrFail();

        $this->assertSame('daur_ulang', $donation->route);
        $this->assertSame('tersedia', $donation->status);
        $this->assertFalse($donation->declaration_confirmed);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $pic->id,
            'food_donation_id' => $donation->id,
            'action' => 'donasi_dibuat',
        ]);
    }

    /**
     * Kondisi dibuka atau disajikan masuk daur_ulang walau belum 4 jam dan pernyataan tidak wajib.
     */
    public function test_kondisi_dibuka_dan_disajikan_otomatis_daur_ulang_walau_belum_lewat_batas(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));
        $pic = User::factory()->pic()->create();

        $responseDibuka = $this->actingAs($pic)->post(route('pic.donations.store'), [
            'menu_name' => 'Sayur Sop & Ayam',
            'portions' => 15,
            'item_type' => 'makanan_matang',
            'food_condition' => 'dibuka',
            'cooked_at' => '2026-12-01T09:30',
        ]);

        $responseDibuka->assertRedirect(route('pic.donations.index'));
        $this->assertStringContainsString('Ompreng sudah dibuka', session('success'));

        $responseDisajikan = $this->actingAs($pic)->post(route('pic.donations.store'), [
            'menu_name' => 'Telur Balado',
            'portions' => 10,
            'item_type' => 'makanan_matang',
            'food_condition' => 'disajikan',
            'cooked_at' => '2026-12-01T09:30',
        ]);

        $responseDisajikan->assertRedirect(route('pic.donations.index'));

        $this->assertSame(2, FoodDonation::query()->where('route', 'daur_ulang')->count());
        $this->assertDatabaseCount('activity_logs', 2);
    }

    /**
     * Produk kemasan memakai expiry_date (endOfDay) untuk batas aman dan mencatat log aktivitas.
     */
    public function test_kemasan_memakai_expiry_date_dan_mencatat_log_aktivitas(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));
        $pic = User::factory()->pic()->create();

        $response = $this->actingAs($pic)->post(route('pic.donations.store'), [
            'menu_name' => 'Susu UHT Kotak',
            'portions' => 50,
            'item_type' => 'kemasan',
            'food_condition' => 'tersegel',
            'expiry_date' => '2026-12-03',
            'declaration_confirmed' => '1',
        ]);

        $response->assertRedirect(route('pic.donations.index'));
        $this->assertStringContainsString('jalur distribusi', session('success'));

        $donation = FoodDonation::query()->firstOrFail();

        $this->assertSame('kemasan', $donation->item_type);
        $this->assertNull($donation->cooked_at);
        $this->assertSame('2026-12-03', $donation->expiry_date->format('Y-m-d'));
        $this->assertSame('2026-12-03 23:59:59', $donation->safe_until->format('Y-m-d H:i:s'));
        $this->assertSame('distribusi', $donation->route);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $pic->id,
            'food_donation_id' => $donation->id,
            'action' => 'donasi_dibuat',
        ]);

        $this->actingAs($pic)
            ->get(route('pic.donations.show', $donation))
            ->assertOk()
            ->assertSee('Kemasan')
            ->assertSee('03/12/2026 23:59 WIB');
    }

    /**
     * Pernyataan keamanan pangan wajib dicentang HANYA jika hasil perhitungan sistem masuk jalur distribusi.
     */
    public function test_validasi_pernyataan_wajib_hanya_saat_jalur_distribusi(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));
        $pic = User::factory()->pic()->create();

        // Makanan matang tersegel belum 4 jam tanpa pernyataan => ditolak
        $this->actingAs($pic)
            ->from(route('pic.donations.create'))
            ->post(route('pic.donations.store'), [
                'menu_name' => 'Nasi Telur Balado',
                'portions' => 30,
                'item_type' => 'makanan_matang',
                'food_condition' => 'tersegel',
                'cooked_at' => '2026-12-01T09:00',
            ])
            ->assertRedirect(route('pic.donations.create'))
            ->assertSessionHasErrors('declaration_confirmed');

        // Kemasan tersegel belum kedaluwarsa tanpa pernyataan => ditolak
        $this->actingAs($pic)
            ->from(route('pic.donations.create'))
            ->post(route('pic.donations.store'), [
                'menu_name' => 'Biskuit Kemasan',
                'portions' => 30,
                'item_type' => 'kemasan',
                'food_condition' => 'tersegel',
                'expiry_date' => '2026-12-05',
            ])
            ->assertRedirect(route('pic.donations.create'))
            ->assertSessionHasErrors('declaration_confirmed');

        $this->assertDatabaseCount('food_donations', 0);
    }

    /**
     * Validasi baru: cooked_at wajib untuk makanan_matang, expiry_date wajib untuk kemasan, porsi 1-1000.
     */
    public function test_validasi_cooked_at_expiry_date_dan_porsi(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));
        $pic = User::factory()->pic()->create();

        // Makanan matang tanpa cooked_at + porsi 0 ditolak
        $this->actingAs($pic)
            ->from(route('pic.donations.create'))
            ->post(route('pic.donations.store'), [
                'menu_name' => 'Menu Uji',
                'portions' => 0,
                'item_type' => 'makanan_matang',
                'food_condition' => 'tersegel',
                'declaration_confirmed' => '1',
            ])
            ->assertSessionHasErrors(['portions', 'cooked_at']);

        // Makanan matang dengan cooked_at di masa depan ditolak
        $this->actingAs($pic)
            ->from(route('pic.donations.create'))
            ->post(route('pic.donations.store'), [
                'menu_name' => 'Menu Uji',
                'portions' => 10,
                'item_type' => 'makanan_matang',
                'food_condition' => 'tersegel',
                'cooked_at' => '2026-12-01T10:05',
                'declaration_confirmed' => '1',
            ])
            ->assertSessionHasErrors('cooked_at');

        // Makanan matang dengan cooked_at > 24 jam lalu ditolak
        $this->actingAs($pic)
            ->from(route('pic.donations.create'))
            ->post(route('pic.donations.store'), [
                'menu_name' => 'Menu Uji',
                'portions' => 1001,
                'item_type' => 'makanan_matang',
                'food_condition' => 'tersegel',
                'cooked_at' => '2026-11-30T09:59',
                'declaration_confirmed' => '1',
            ])
            ->assertSessionHasErrors(['portions', 'cooked_at']);

        // Kemasan tanpa expiry_date ditolak
        $this->actingAs($pic)
            ->from(route('pic.donations.create'))
            ->post(route('pic.donations.store'), [
                'menu_name' => 'Susu Kotak',
                'portions' => 10,
                'item_type' => 'kemasan',
                'food_condition' => 'tersegel',
                'declaration_confirmed' => '1',
            ])
            ->assertSessionHasErrors('expiry_date');
    }

    /**
     * Upload file non-gambar meskipun berekstensi .jpg ditolak, dan foto valid disimpan dengan nama acak.
     */
    public function test_upload_file_non_gambar_ditolak_dan_foto_valid_disimpan_dengan_nama_hash(): void
    {
        Storage::fake('private');
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));
        $pic = User::factory()->pic()->create();

        $fakeImageByExtOnly = UploadedFile::fake()->createWithContent('berkas-palsu.jpg', 'bukan-isi-gambar-asli');

        $this->actingAs($pic)
            ->from(route('pic.donations.create'))
            ->post(route('pic.donations.store'), [
                'menu_name' => 'Nasi Goreng',
                'portions' => 15,
                'item_type' => 'makanan_matang',
                'food_condition' => 'tersegel',
                'cooked_at' => '2026-12-01T09:30',
                'photo' => $fakeImageByExtOnly,
                'declaration_confirmed' => '1',
            ])
            ->assertSessionHasErrors('photo');

        $oversizedFile = UploadedFile::fake()->create('terlalu-besar.jpg', 2100, 'image/jpeg');

        $this->actingAs($pic)
            ->from(route('pic.donations.create'))
            ->post(route('pic.donations.store'), [
                'menu_name' => 'Nasi Goreng',
                'portions' => 15,
                'item_type' => 'makanan_matang',
                'food_condition' => 'tersegel',
                'cooked_at' => '2026-12-01T09:30',
                'photo' => $oversizedFile,
                'declaration_confirmed' => '1',
            ])
            ->assertSessionHasErrors('photo');

        $this->assertDatabaseCount('food_donations', 0);

        $validPhoto = UploadedFile::fake()->image('nama-asli-dari-hp.png', 300, 300);

        $this->actingAs($pic)
            ->post(route('pic.donations.store'), [
                'menu_name' => 'Nasi Goreng Sehat',
                'portions' => 25,
                'item_type' => 'makanan_matang',
                'food_condition' => 'tersegel',
                'cooked_at' => '2026-12-01T09:30',
                'photo' => $validPhoto,
                'declaration_confirmed' => '1',
            ])
            ->assertRedirect(route('pic.donations.index'));

        $donation = FoodDonation::query()->firstOrFail();

        $this->assertNotNull($donation->photo_path);
        $this->assertStringStartsWith('donations/', $donation->photo_path);
        $this->assertStringNotContainsString('nama-asli-dari-hp', $donation->photo_path);
        Storage::disk('private')->assertExists($donation->photo_path);
    }

    /**
     * PIC tidak dapat melihat detail donasi milik PIC lain (403), sedangkan Admin diizinkan oleh Policy.
     */
    public function test_pic_tidak_bisa_melihat_donasi_pic_lain_dan_admin_boleh_melihat_semua(): void
    {
        $picA = User::factory()->pic()->create();
        $picB = User::factory()->pic()->create();
        $admin = User::factory()->admin()->create();

        $donasiPicB = FoodDonation::factory()->create([
            'pic_id' => $picB->id,
            'menu_name' => 'Menu Rahasia PIC B',
        ]);

        $this->actingAs($picA)->get(route('pic.donations.show', $donasiPicB))->assertForbidden();
        $this->actingAs($picA)
            ->get(route('pic.donations.index'))
            ->assertOk()
            ->assertDontSee('Menu Rahasia PIC B');

        $this->actingAs($picB)
            ->get(route('pic.donations.show', $donasiPicB))
            ->assertOk()
            ->assertSee('Menu Rahasia PIC B')
            ->assertSee('Tersedia');

        $this->assertTrue(Gate::forUser($admin)->allows('view', $donasiPicB));
    }

    /**
     * Halaman daftar donasi PIC menggunakan paginasi 10 item per halaman.
     */
    public function test_daftar_donasi_pic_menggunakan_paginate_sepuluh(): void
    {
        $pic = User::factory()->pic()->create();

        FoodDonation::factory()->count(12)->create([
            'pic_id' => $pic->id,
        ]);

        $pageOne = $this->actingAs($pic)->get(route('pic.donations.index'));
        $pageOne->assertOk();
        $this->assertCount(10, $pageOne->viewData('donations'));

        $pageTwo = $this->actingAs($pic)->get(route('pic.donations.index', ['page' => 2]));
        $pageTwo->assertOk();
        $this->assertCount(2, $pageTwo->viewData('donations'));
    }

    /**
     * Halaman detail donasi PIC menampilkan maks 3 mitra terverifikasi terdekat sesuai jalur
     * yang masih terjangkau beserta tautan Kabari via WhatsApp berformat 62.
     */
    public function test_detail_donasi_pic_menampilkan_tiga_mitra_terdekat_dengan_tautan_whatsapp(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0, 'Asia/Jakarta'));

        $pic = User::factory()->pic()->create([
            'organization_name' => 'SDN Merdeka 01',
            'latitude' => -6.8200,
            'longitude' => 107.1400,
        ]);

        $mitraSatu = User::factory()->mitra('distribusi')->verified()->create([
            'organization_name' => 'Panti Terdekat 1',
            'phone' => '081111111111',
            'latitude' => -6.8250,
            'longitude' => 107.1400,
        ]);
        $mitraDua = User::factory()->mitra('distribusi')->verified()->create([
            'organization_name' => 'Panti Terdekat 2',
            'phone' => '+62 822-2222-2222',
            'latitude' => -6.8350,
            'longitude' => 107.1400,
        ]);
        $mitraTiga = User::factory()->mitra('distribusi')->verified()->create([
            'organization_name' => 'Panti Terdekat 3',
            'phone' => '628333333333',
            'latitude' => -6.8500,
            'longitude' => 107.1400,
        ]);
        $mitraKeempat = User::factory()->mitra('distribusi')->verified()->create([
            'organization_name' => 'Panti Keempat Agak Jauh',
            'phone' => '084444444444',
            'latitude' => -6.8800,
            'longitude' => 107.1400,
        ]);
        $mitraTidakTerjangkau = User::factory()->mitra('distribusi')->verified()->create([
            'organization_name' => 'Panti Sangat Jauh',
            'phone' => '085555555555',
            'latitude' => -6.5000,
            'longitude' => 107.1400,
        ]);
        $mitraBelumVerifikasi = User::factory()->mitra('distribusi')->unverified()->create([
            'organization_name' => 'Panti Belum Verifikasi',
            'phone' => '086666666666',
            'latitude' => -6.8205,
            'longitude' => 107.1400,
        ]);
        $mitraDaurUlang = User::factory()->mitra('daur_ulang')->verified()->create([
            'organization_name' => 'Kompos Dekat Sekali',
            'phone' => '087777777777',
            'latitude' => -6.8202,
            'longitude' => 107.1400,
        ]);

        // Donasi distribusi (tersisa 45 menit: 3 mitra terdekat terjangkau, mitra 35+ km tidak terjangkau)
        $donasiDistribusi = FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'menu_name' => 'Nasi Box Segel MBG',
            'portions' => 45,
            'route' => 'distribusi',
            'status' => 'tersedia',
            'safe_until' => now()->addMinutes(45),
        ]);

        $response = $this->actingAs($pic)->get(route('pic.donations.show', $donasiDistribusi));
        $response->assertOk()
            ->assertSee('Kabari Mitra Terdekat via WhatsApp')
            ->assertSee($mitraSatu->organization_name)
            ->assertSee($mitraDua->organization_name)
            ->assertSee($mitraTiga->organization_name)
            ->assertDontSee($mitraKeempat->organization_name)
            ->assertDontSee($mitraTidakTerjangkau->organization_name)
            ->assertDontSee($mitraBelumVerifikasi->organization_name)
            ->assertDontSee($mitraDaurUlang->organization_name)
            ->assertSee('https://wa.me/6281111111111?text=', false)
            ->assertSee('https://wa.me/6282222222222?text=', false)
            ->assertSee('https://wa.me/628333333333?text=', false)
            ->assertSee(rawurlencode('Nasi Box Segel MBG'), false)
            ->assertSee(rawurlencode('45 porsi'), false)
            ->assertSee(rawurlencode('01/12/2026 10:45 WIB'), false)
            ->assertSee(rawurlencode(route('mitra.donations.index')), false);

        // Donasi daur_ulang menampilkan mitra daur ulang terverifikasi yang sesuai
        $donasiDaurUlang = FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'menu_name' => 'Menu Terbuka Sisa',
            'portions' => 15,
            'food_condition' => 'dibuka',
            'route' => 'daur_ulang',
            'status' => 'tersedia',
            'safe_until' => now()->subHours(2),
        ]);

        $this->actingAs($pic)
            ->get(route('pic.donations.show', $donasiDaurUlang))
            ->assertOk()
            ->assertSee($mitraDaurUlang->organization_name)
            ->assertSee('https://wa.me/6287777777777?text=', false)
            ->assertDontSee($mitraSatu->organization_name);
    }

    /**
     * Halaman utama dan form input PIC menampilkan istilah surplus ompreng MBG,
     * mempertahankan tagline, serta menjelaskan syarat distribusi ompreng belum dibuka.
     */
    public function test_istilah_surplus_ompreng_mbg_dan_penjelasan_syarat_distribusi_tampil(): void
    {
        $pic = User::factory()->pic()->create();

        $this->get('/')
            ->assertOk()
            ->assertSee('surplus ompreng MBG')
            ->assertSee('Sisa MBG, jadi guna.')
            ->assertSee('daur ulang');

        $this->actingAs($pic)
            ->get(route('pic.donations.create'))
            ->assertOk()
            ->assertSee('surplus ompreng MBG')
            ->assertSee('belum dibuka')
            ->assertSee('belum melewati batas waktu aman')
            ->assertSee('didistribusikan');
    }
}
