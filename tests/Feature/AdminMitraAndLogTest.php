<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\FoodDonation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMitraAndLogTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Admin dapat melihat daftar mitra (termasuk empty state & paginasi), memverifikasi, mencabut verifikasi, dan log tercatat.
     */
    public function test_admin_dapat_verifikasi_dan_cabut_verifikasi_mitra_serta_catat_log(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Utama']);

        // Empty state sebelum ada mitra
        $this->actingAs($admin)
            ->get(route('admin.mitra.index'))
            ->assertOk()
            ->assertSee('Belum ada mitra terdaftar');

        $mitraBaru = User::factory()->mitra('distribusi')->unverifiedMitra()->create([
            'name' => 'Rina Baru',
            'organization_name' => 'Posyandu Melati',
            'address' => 'Jl. Siliwangi Cianjur',
        ]);

        // Sebelum diverifikasi, mitra tidak boleh membuka /mitra/donasi
        $this->actingAs($mitraBaru)->get(route('mitra.donations.index'))->assertForbidden();

        // Admin memverifikasi mitra
        $this->actingAs($admin)
            ->post(route('admin.mitra.verify', $mitraBaru))
            ->assertRedirect(route('admin.mitra.index'))
            ->assertSessionHas('success');

        $this->assertTrue($mitraBaru->fresh()->is_verified);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'mitra_diverifikasi',
        ]);

        // Setelah diverifikasi, mitra dapat membuka /mitra/donasi
        $this->actingAs($mitraBaru->refresh())->get(route('mitra.donations.index'))->assertOk();

        // Admin mencabut verifikasi mitra
        $this->actingAs($admin)
            ->post(route('admin.mitra.revoke', $mitraBaru))
            ->assertRedirect(route('admin.mitra.index'))
            ->assertSessionHas('success');

        $this->assertFalse($mitraBaru->fresh()->is_verified);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'verifikasi_mitra_dicabut',
        ]);

        // Setelah dicabut, mitra kembali ditolak 403
        $this->actingAs($mitraBaru->refresh())->get(route('mitra.donations.index'))->assertForbidden();

        // Uji paginasi 10 pada /admin/mitra (total 12 mitra)
        User::factory()->mitra()->count(11)->create();

        $pageOne = $this->actingAs($admin)->get(route('admin.mitra.index'));
        $pageOne->assertOk();
        $this->assertCount(10, $pageOne->viewData('mitras'));

        $pageTwo = $this->actingAs($admin)->get(route('admin.mitra.index', ['page' => 2]));
        $pageTwo->assertOk();
        $this->assertCount(2, $pageTwo->viewData('mitras'));
    }

    /**
     * Non-admin (PIC dan Mitra) mendapat 403 saat mengakses halaman dan aksi admin.
     */
    public function test_non_admin_mendapat_403_pada_rute_admin_mitra_dan_log(): void
    {
        $admin = User::factory()->admin()->create();
        $pic = User::factory()->pic()->create();
        $mitra = User::factory()->mitra('distribusi')->verified()->create();

        // Tamu diarahkan ke login
        $this->get(route('admin.mitra.index'))->assertRedirect(route('login'));
        $this->get(route('admin.logs.index'))->assertRedirect(route('login'));

        // PIC ditolak 403
        $this->actingAs($pic)->get(route('admin.mitra.index'))->assertForbidden();
        $this->actingAs($pic)->post(route('admin.mitra.verify', $mitra))->assertForbidden();
        $this->actingAs($pic)->post(route('admin.mitra.revoke', $mitra))->assertForbidden();
        $this->actingAs($pic)->get(route('admin.logs.index'))->assertForbidden();

        // Mitra ditolak 403
        $this->actingAs($mitra)->get(route('admin.mitra.index'))->assertForbidden();
        $this->actingAs($mitra)->post(route('admin.mitra.verify', $mitra))->assertForbidden();
        $this->actingAs($mitra)->post(route('admin.mitra.revoke', $mitra))->assertForbidden();
        $this->actingAs($mitra)->get(route('admin.logs.index'))->assertForbidden();

        // Target bukan mitra (misal PIC) juga ditolak oleh UserPolicy::verifyMitra
        $this->actingAs($admin)->post(route('admin.mitra.verify', $pic))->assertForbidden();
    }

    /**
     * Admin dapat melihat activity_logs terbaru (paginate 20) dan memfilter berdasarkan aksi.
     */
    public function test_admin_dapat_melihat_log_dengan_paginasi_20_dan_filter_aksi(): void
    {
        $admin = User::factory()->admin()->create();
        $pic = User::factory()->pic()->create(['name' => 'PIC Pencatat']);
        $donasi = FoodDonation::factory()->create([
            'pic_id' => $pic->id,
            'menu_name' => 'Menu Log Demo',
        ]);

        ActivityLog::factory()->count(20)->create([
            'user_id' => $pic->id,
            'food_donation_id' => $donasi->id,
            'action' => 'donasi_dibuat',
            'description' => 'Log donasi dibuat',
        ]);

        ActivityLog::factory()->count(5)->create([
            'user_id' => null,
            'food_donation_id' => $donasi->id,
            'action' => 'donasi_kedaluwarsa',
            'description' => 'Log kedaluwarsa sistem',
        ]);

        $pageOne = $this->actingAs($admin)->get(route('admin.logs.index'));
        $pageOne->assertOk();
        $this->assertCount(20, $pageOne->viewData('logs'));

        $pageTwo = $this->actingAs($admin)->get(route('admin.logs.index', ['page' => 2]));
        $pageTwo->assertOk();
        $this->assertCount(5, $pageTwo->viewData('logs'));

        // Filter aksi donasi_kedaluwarsa
        $filtered = $this->actingAs($admin)->get(route('admin.logs.index', ['action' => 'donasi_kedaluwarsa']));
        $filtered->assertOk()
            ->assertSee('Log kedaluwarsa sistem')
            ->assertSee('Menu Log Demo')
            ->assertDontSee('Log donasi dibuat');
        $this->assertCount(5, $filtered->viewData('logs'));
    }
}
