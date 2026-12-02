<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get(route('archives.index'))->assertRedirect(route('login'));
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    }

    public function test_halaman_login_dapat_dibuka_dan_root_diarahkan_ke_dashboard(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Masuk');
        $this->get('/')->assertRedirect('/dashboard');
    }

    public function test_user_dapat_login_dengan_kredensial_benar(): void
    {
        $user = $this->buatUser($this->buatDivisi('Keuangan'), ['email' => 'keuangan@arsip.test']);

        $this->post(route('login.attempt'), [
            'email' => 'keuangan@arsip.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'login', 'user_id' => $user->id]);
    }

    public function test_login_dengan_password_salah_ditolak_dan_dicatat(): void
    {
        $this->buatUser($this->buatDivisi('Keuangan'), ['email' => 'keuangan@arsip.test']);

        $this->post(route('login.attempt'), [
            'email' => 'keuangan@arsip.test',
            'password' => 'salah-total',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'login_gagal']);
    }

    public function test_akun_nonaktif_tidak_dapat_login(): void
    {
        $this->buatUser($this->buatDivisi('Keuangan'), [
            'email' => 'nonaktif@arsip.test',
            'is_active' => false,
        ]);

        $this->post(route('login.attempt'), [
            'email' => 'nonaktif@arsip.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_akun_yang_dinonaktifkan_saat_login_langsung_dikeluarkan(): void
    {
        $user = $this->buatUser($this->buatDivisi('Keuangan'), ['is_active' => false]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_user_dapat_logout_dan_dicatat(): void
    {
        $user = $this->buatUser($this->buatDivisi('Keuangan'));

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'logout', 'user_id' => $user->id]);
    }

    public function test_logout_hanya_lewat_post(): void
    {
        $user = $this->buatUser($this->buatDivisi('Keuangan'));

        $this->actingAs($user)->get('/logout')->assertStatus(405);
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_yang_sudah_login_tidak_bisa_membuka_halaman_login(): void
    {
        $user = $this->buatUser($this->buatDivisi('Keuangan'));

        $this->actingAs($user)->get(route('login'))->assertRedirect();
    }

    public function test_login_dibatasi_setelah_lima_kali_gagal(): void
    {
        $this->buatUser($this->buatDivisi('Keuangan'), ['email' => 'keuangan@arsip.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), [
                'email' => 'keuangan@arsip.test',
                'password' => 'salah',
            ]);
        }

        // Percobaan ke-6 diblokir walau password benar
        $this->post(route('login.attempt'), [
            'email' => 'keuangan@arsip.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertStringContainsString('Terlalu banyak', session('errors')->first('email'));
        $this->assertGuest();
    }
}
