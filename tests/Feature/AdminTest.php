<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->admin = $this->buatSuperadmin(['name' => 'Admin Utama']);
    }

    // --------------------------------------------------------------- folder

    public function test_superadmin_dapat_menambah_dan_mengubah_folder(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.folders.store'), ['nama' => 'Kepangkatan'])
            ->assertRedirect(route('admin.folders.index'));

        $folder = Folder::where('slug', 'kepangkatan')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.folders.update', $folder), ['nama' => 'Kepangkatan Baru'])
            ->assertRedirect(route('admin.folders.index'));

        $this->assertDatabaseHas('folders', ['id' => $folder->id, 'nama' => 'Kepangkatan Baru', 'slug' => 'kepangkatan-baru']);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tambah', 'user_id' => $this->admin->id]);
    }

    public function test_nama_folder_tidak_boleh_kembar_walau_beda_huruf_besar(): void
    {
        $this->buatFolder('Jabatan');

        $this->actingAs($this->admin)
            ->post(route('admin.folders.store'), ['nama' => 'jabatan'])
            ->assertSessionHasErrors('nama');

        $this->assertDatabaseCount('folders', 1);
    }

    public function test_folder_yang_dipakai_arsip_tidak_bisa_dihapus(): void
    {
        $divisi = $this->buatDivisi('Keuangan');
        $folder = $this->buatFolder('Jabatan');
        $this->buatArsip($divisi, $folder, $this->buatUser($divisi));

        $this->actingAs($this->admin)
            ->delete(route('admin.folders.destroy', $folder))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('folders', ['id' => $folder->id]);
    }

    public function test_folder_kosong_dapat_dihapus(): void
    {
        $folder = $this->buatFolder('Sementara');

        $this->actingAs($this->admin)
            ->delete(route('admin.folders.destroy', $folder))
            ->assertRedirect(route('admin.folders.index'));

        $this->assertDatabaseMissing('folders', ['id' => $folder->id]);
    }

    // --------------------------------------------------------------- divisi

    public function test_divisi_yang_masih_punya_akun_tidak_bisa_dihapus(): void
    {
        $divisi = $this->buatDivisi('Dapur');
        $this->buatUser($divisi);

        $this->actingAs($this->admin)
            ->delete(route('admin.divisions.destroy', $divisi))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('divisions', ['id' => $divisi->id]);
    }

    public function test_divisi_kosong_dapat_dihapus_dan_nama_tidak_boleh_kembar(): void
    {
        $divisi = $this->buatDivisi('Dapur');

        $this->actingAs($this->admin)
            ->post(route('admin.divisions.store'), ['nama' => 'dapur'])
            ->assertSessionHasErrors('nama');

        $this->actingAs($this->admin)
            ->delete(route('admin.divisions.destroy', $divisi))
            ->assertRedirect(route('admin.divisions.index'));

        $this->assertDatabaseMissing('divisions', ['id' => $divisi->id]);
    }

    // ----------------------------------------------------------------- user

    public function test_superadmin_dapat_membuat_beberapa_akun_dalam_satu_divisi(): void
    {
        $divisi = $this->buatDivisi('Keuangan');

        foreach (['satu', 'dua'] as $nama) {
            $this->actingAs($this->admin)->post(route('admin.users.store'), [
                'name' => "Staf {$nama}",
                'email' => "{$nama}@arsip.test",
                'role' => 'user',
                'division_id' => $divisi->id,
                'password' => 'rahasia123',
                'password_confirmation' => 'rahasia123',
                'is_active' => 1,
            ])->assertRedirect(route('admin.users.index'));
        }

        $this->assertSame(2, User::where('division_id', $divisi->id)->count());

        $user = User::where('email', 'satu@arsip.test')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertNotSame('rahasia123', $user->password);
    }

    public function test_validasi_pembuatan_akun(): void
    {
        $divisi = $this->buatDivisi('Keuangan');
        $this->buatUser($divisi, ['email' => 'ada@arsip.test']);

        // Role user wajib punya divisi
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'A', 'email' => 'a@arsip.test', 'role' => 'user',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('division_id');

        // Password pendek
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'A', 'email' => 'a@arsip.test', 'role' => 'user', 'division_id' => $divisi->id,
            'password' => 'pendek', 'password_confirmation' => 'pendek',
        ])->assertSessionHasErrors('password');

        // Konfirmasi tidak cocok
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'A', 'email' => 'a@arsip.test', 'role' => 'user', 'division_id' => $divisi->id,
            'password' => 'rahasia123', 'password_confirmation' => 'beda12345',
        ])->assertSessionHasErrors('password');

        // Email sudah dipakai
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'A', 'email' => 'ada@arsip.test', 'role' => 'user', 'division_id' => $divisi->id,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('email');
    }

    public function test_akun_superadmin_tidak_terikat_divisi(): void
    {
        $divisi = $this->buatDivisi('Keuangan');

        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'Admin Dua', 'email' => 'admin2@arsip.test', 'role' => 'superadmin',
            'division_id' => $divisi->id, // sengaja diisi
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'is_active' => 1,
        ]);

        $this->assertNull(User::where('email', 'admin2@arsip.test')->firstOrFail()->division_id);
    }

    public function test_edit_akun_dengan_password_kosong_tidak_mengubah_password(): void
    {
        $divisi = $this->buatDivisi('Keuangan');
        $user = $this->buatUser($divisi, ['email' => 'staf@arsip.test']);
        $lama = $user->password;

        $this->actingAs($this->admin)->put(route('admin.users.update', $user), [
            'name' => 'Nama Baru', 'email' => 'staf@arsip.test', 'role' => 'user',
            'division_id' => $divisi->id, 'password' => '', 'password_confirmation' => '', 'is_active' => 1,
        ])->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame($lama, $user->password);
    }

    public function test_akun_dinonaktifkan_tidak_bisa_login_dan_bisa_diaktifkan_lagi(): void
    {
        $user = $this->buatUser($this->buatDivisi('Keuangan'), ['email' => 'staf@arsip.test']);

        $this->actingAs($this->admin)
            ->patch(route('admin.users.toggle', $user))
            ->assertSessionHas('success');

        $this->assertFalse($user->fresh()->is_active);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'nonaktifkan', 'user_id' => $this->admin->id]);

        auth()->logout();
        $this->post(route('login.attempt'), ['email' => 'staf@arsip.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->admin)->patch(route('admin.users.toggle', $user));
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_superadmin_tidak_bisa_menonaktifkan_atau_menghapus_diri_sendiri(): void
    {
        $this->actingAs($this->admin)
            ->patch(route('admin.users.toggle', $this->admin))
            ->assertSessionHas('error');

        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $this->admin))
            ->assertSessionHas('error');

        $this->assertTrue($this->admin->fresh()->is_active);
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_superadmin_tidak_bisa_menurunkan_role_atau_status_dirinya_lewat_edit(): void
    {
        $divisi = $this->buatDivisi('Keuangan');

        $this->actingAs($this->admin)->put(route('admin.users.update', $this->admin), [
            'name' => 'Admin Utama', 'email' => $this->admin->email,
            'role' => 'user', 'division_id' => $divisi->id, 'is_active' => 0,
        ]);

        $admin = $this->admin->fresh();
        $this->assertSame(User::ROLE_SUPERADMIN, $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertNull($admin->division_id);
    }

    public function test_akun_yang_pernah_mengunggah_arsip_tidak_bisa_dihapus(): void
    {
        $divisi = $this->buatDivisi('Keuangan');
        $user = $this->buatUser($divisi);
        $this->buatArsip($divisi, $this->buatFolder(), $user);

        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $user))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_hapus_akun_tanpa_arsip_mempertahankan_riwayat_log(): void
    {
        $user = $this->buatUser($this->buatDivisi('Keuangan'));
        $log = ActivityLog::create(['user_id' => $user->id, 'aksi' => 'login', 'deskripsi' => 'Login lama']);

        $this->actingAs($this->admin)
            ->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseHas('activity_logs', ['id' => $log->id, 'user_id' => null]);
    }

    // ------------------------------------------------------------------ log

    public function test_halaman_log_menampilkan_dan_memfilter_aktivitas(): void
    {
        $divisi = $this->buatDivisi('Keuangan');
        ActivityLog::create(['aksi' => 'upload', 'deskripsi' => 'Upload dokumen alfa', 'division_id' => $divisi->id]);
        ActivityLog::create(['aksi' => 'hapus', 'deskripsi' => 'Hapus dokumen beta']);

        $this->actingAs($this->admin)
            ->get(route('admin.logs.index'))
            ->assertOk()
            ->assertSee('Upload dokumen alfa')
            ->assertSee('Hapus dokumen beta');

        $this->actingAs($this->admin)
            ->get(route('admin.logs.index', ['aksi' => 'upload']))
            ->assertSee('Upload dokumen alfa')
            ->assertDontSee('Hapus dokumen beta');

        $this->actingAs($this->admin)
            ->get(route('admin.logs.index', ['division' => $divisi->id]))
            ->assertSee('Upload dokumen alfa')
            ->assertDontSee('Hapus dokumen beta');

        $this->actingAs($this->admin)
            ->get(route('admin.logs.index', ['q' => 'beta']))
            ->assertSee('Hapus dokumen beta')
            ->assertDontSee('Upload dokumen alfa');
    }

    public function test_filter_tanggal_log_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.logs.index', ['dari' => '2026-12-31', 'sampai' => '2026-01-01']))
            ->assertSessionHasErrors('sampai');
    }
}
