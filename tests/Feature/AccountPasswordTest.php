<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ApiTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountPasswordTest extends TestCase
{
    use RefreshDatabase;

    private function data(array $ubah = []): array
    {
        return array_merge([
            'current_password' => 'password',
            'password' => 'KataBaru123',
            'password_confirmation' => 'KataBaru123',
        ], $ubah);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('account.password.edit'))->assertRedirect(route('login'));
        $this->put(route('account.password.update'), $this->data())->assertRedirect(route('login'));
    }

    public function test_semua_peran_dapat_membuka_form_termasuk_mitra_belum_terverifikasi(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->pic()->create(), User::factory()->mitra('distribusi')->create()] as $pengguna) {
            $this->actingAs($pengguna)->get(route('account.password.edit'))->assertOk()->assertSee('Ganti Kata Sandi');
        }
    }

    public function test_password_berhasil_diganti_dan_dicatat(): void
    {
        $pic = User::factory()->pic()->create();

        $this->actingAs($pic)->put(route('account.password.update'), $this->data())
            ->assertRedirect(route('account.password.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('KataBaru123', $pic->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['user_id' => $pic->id, 'action' => 'password_diubah']);
        $this->assertSame('Kata sandi diganti', ActivityLog::labelAksi('password_diubah'));
    }

    public function test_password_lama_salah_ditolak(): void
    {
        $pic = User::factory()->pic()->create();

        $this->actingAs($pic)->put(route('account.password.update'), $this->data(['current_password' => 'salah']))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $pic->fresh()->password));
    }

    public function test_aturan_password_baru_ditegakkan(): void
    {
        $pic = User::factory()->pic()->create();

        $kasus = [
            'terlalu pendek' => $this->data(['password' => 'Ab1', 'password_confirmation' => 'Ab1']),
            'tanpa angka' => $this->data(['password' => 'HurufSajaYa', 'password_confirmation' => 'HurufSajaYa']),
            'tanpa huruf' => $this->data(['password' => '1234567890', 'password_confirmation' => '1234567890']),
            'konfirmasi beda' => $this->data(['password_confirmation' => 'Lain12345']),
            'sama dengan lama' => $this->data(['password' => 'password', 'password_confirmation' => 'password']),
        ];

        foreach ($kasus as $nama => $payload) {
            $respons = $this->actingAs($pic)->put(route('account.password.update'), $payload);

            $this->assertTrue(session()->has('errors') && session('errors')->has('password'), "Kasus tidak ditolak: {$nama}");
            $respons->assertRedirect();
            session()->forget('errors');
        }

        $this->assertTrue(Hash::check('password', $pic->fresh()->password));
    }

    public function test_token_api_dan_sesi_perangkat_lain_dicabut(): void
    {
        config(['session.driver' => 'database']);
        $mitra = User::factory()->mitra('distribusi')->verified()->create();
        $token = app(ApiTokenService::class)->terbitkan($mitra, 'HP')['token'];

        DB::table('sessions')->insert([
            'id' => 'sesi-perangkat-lain',
            'user_id' => $mitra->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'uji',
            'payload' => '',
            'last_activity' => time(),
        ]);

        $this->actingAs($mitra)->put(route('account.password.update'), $this->data())->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-perangkat-lain']);
        $this->assertDatabaseCount('api_tokens', 0);
        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/claims')->assertUnauthorized();
    }
}
