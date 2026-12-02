<?php

namespace Tests\Feature;

use App\Models\Archive;
use App\Models\Employee;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/**
 * Hak akses:
 *  - akun divisi : lihat, unduh, dan TAMBAH arsip/pegawai di divisinya; TIDAK bisa edit/hapus
 *  - superadmin  : tambah, edit, hapus arsip dan pegawai
 */
class HakAksesTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private $keuangan;
    private Folder $folder;
    private User $keu1;
    private User $admin;
    private Archive $arsip;
    private Employee $pegawaiKosong;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->keuangan = $this->buatDivisi('Keuangan');
        $this->folder = $this->buatFolder('Kepangkatan');
        $this->keu1 = $this->buatUser($this->keuangan);
        $this->admin = $this->buatSuperadmin();

        $this->arsip = $this->buatArsip($this->keuangan, $this->folder, $this->keu1, [
            'nama_pegawai' => 'Budi Keuangan',
            'nama_dokumen' => 'SK Keuangan',
        ]);
        $this->pegawaiKosong = $this->buatPegawai($this->keuangan, ['nama' => 'Pegawai Kosong']);
    }

    private function dataArsip(array $tambahan = []): array
    {
        return array_merge([
            'folder_id' => $this->folder->id,
            'employee_id' => $this->arsip->employee_id,
            'nama_dokumen' => 'Dokumen Baru',
            'judul' => ['Tahun 1'],
            'files' => [UploadedFile::fake()->create('baru.pdf', 50, 'application/pdf')],
        ], $tambahan);
    }

    // ============================================================ ARSIP: akun divisi

    public function test_akun_divisi_dapat_melihat_dan_mengunduh_arsip_divisinya(): void
    {
        $file = $this->arsip->files()->first();

        $this->actingAs($this->keu1)->get(route('archives.index'))->assertOk()->assertSee('Budi Keuangan');
        $this->actingAs($this->keu1)->get(route('archives.show', $this->arsip))->assertOk();
        $this->actingAs($this->keu1)->get(route('archives.files.show', [$this->arsip, $file]))->assertOk();
        $this->actingAs($this->keu1)->get(route('archives.files.download', [$this->arsip, $file]))->assertOk();
    }

    public function test_akun_divisi_tetap_boleh_menambah_arsip(): void
    {
        $this->actingAs($this->keu1)->get(route('archives.create'))->assertOk();

        $this->actingAs($this->keu1)
            ->post(route('archives.store'), $this->dataArsip())
            ->assertSessionDoesntHaveErrors();

        $this->assertDatabaseCount('archives', 2);
        $this->assertDatabaseHas('archives', [
            'nama_dokumen' => 'Dokumen Baru',
            'division_id' => $this->keuangan->id,
            'user_id' => $this->keu1->id,
        ]);
    }

    public function test_akun_divisi_tidak_bisa_mengedit_arsip_walau_milik_divisinya(): void
    {
        $this->actingAs($this->keu1)->get(route('archives.edit', $this->arsip))->assertForbidden();

        $this->actingAs($this->keu1)->put(route('archives.update', $this->arsip), [
            'folder_id' => $this->folder->id,
            'employee_id' => $this->arsip->employee_id,
            'nama_dokumen' => 'DIUBAH',
        ])->assertForbidden();

        $this->assertDatabaseHas('archives', ['id' => $this->arsip->id, 'nama_dokumen' => 'SK Keuangan']);
        $this->assertDatabaseMissing('archives', ['nama_dokumen' => 'DIUBAH']);
    }

    public function test_akun_divisi_tidak_bisa_menghapus_arsip_walau_milik_divisinya(): void
    {
        $file = $this->arsip->files()->first();

        $this->actingAs($this->keu1)
            ->delete(route('archives.destroy', $this->arsip))
            ->assertForbidden();

        $this->assertDatabaseHas('archives', ['id' => $this->arsip->id]);
        Storage::disk('local')->assertExists($file->path);
    }

    // ================================================================ ARSIP: superadmin

    public function test_superadmin_dapat_menambah_mengedit_dan_menghapus_arsip(): void
    {
        $this->actingAs($this->admin)->post(route('archives.store'), $this->dataArsip([
            'division_id' => $this->keuangan->id,
        ]))->assertSessionDoesntHaveErrors();
        $this->assertDatabaseCount('archives', 2);

        $this->actingAs($this->admin)->get(route('archives.edit', $this->arsip))->assertOk();
        $this->actingAs($this->admin)->put(route('archives.update', $this->arsip), [
            'folder_id' => $this->folder->id,
            'employee_id' => $this->arsip->employee_id,
            'nama_dokumen' => 'Diubah Admin',
        ])->assertRedirect(route('archives.show', $this->arsip));
        $this->assertDatabaseHas('archives', ['id' => $this->arsip->id, 'nama_dokumen' => 'Diubah Admin']);

        $this->actingAs($this->admin)
            ->delete(route('archives.destroy', $this->arsip))
            ->assertRedirect(route('archives.index'));
        $this->assertDatabaseMissing('archives', ['id' => $this->arsip->id]);
    }

    // ============================================================ PEGAWAI: akun divisi

    public function test_akun_divisi_tetap_boleh_menambah_pegawai(): void
    {
        $this->actingAs($this->keu1)->get(route('employees.create'))->assertOk();

        $this->actingAs($this->keu1)->post(route('employees.store'), [
            'nama' => 'Pegawai Baru',
            'nip' => '199001012020011001',
        ])->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('employees', ['nama' => 'Pegawai Baru', 'division_id' => $this->keuangan->id]);
    }

    public function test_akun_divisi_tidak_bisa_mengedit_pegawai_walau_milik_divisinya(): void
    {
        $this->actingAs($this->keu1)->get(route('employees.edit', $this->pegawaiKosong))->assertForbidden();

        $this->actingAs($this->keu1)->put(route('employees.update', $this->pegawaiKosong), [
            'nama' => 'DIUBAH',
            'nip' => $this->pegawaiKosong->nip,
        ])->assertForbidden();

        $this->assertDatabaseHas('employees', ['id' => $this->pegawaiKosong->id, 'nama' => 'Pegawai Kosong']);
        $this->assertDatabaseMissing('employees', ['nama' => 'DIUBAH']);
    }

    public function test_akun_divisi_tidak_bisa_menghapus_pegawai_walau_milik_divisinya(): void
    {
        $this->actingAs($this->keu1)
            ->delete(route('employees.destroy', $this->pegawaiKosong))
            ->assertForbidden();

        $this->assertDatabaseHas('employees', ['id' => $this->pegawaiKosong->id]);
    }

    public function test_akun_divisi_tetap_dapat_melihat_pegawai_divisinya(): void
    {
        $this->actingAs($this->keu1)->get(route('employees.index'))->assertOk()->assertSee('Pegawai Kosong');
        $this->actingAs($this->keu1)->get(route('employees.show', $this->pegawaiKosong))->assertOk();
    }

    // ================================================================ PEGAWAI: superadmin

    public function test_superadmin_dapat_mengedit_dan_menghapus_pegawai(): void
    {
        $this->actingAs($this->admin)->get(route('employees.edit', $this->pegawaiKosong))->assertOk();

        $this->actingAs($this->admin)->put(route('employees.update', $this->pegawaiKosong), [
            'nama' => 'Nama Diperbaiki',
            'nip' => $this->pegawaiKosong->nip,
        ])->assertRedirect(route('employees.index'));
        $this->assertDatabaseHas('employees', ['id' => $this->pegawaiKosong->id, 'nama' => 'Nama Diperbaiki']);

        $this->actingAs($this->admin)
            ->delete(route('employees.destroy', $this->pegawaiKosong))
            ->assertRedirect(route('employees.index'));
        $this->assertDatabaseMissing('employees', ['id' => $this->pegawaiKosong->id]);
    }

    // ================================================================ tampilan tombol
    // Catatan: URL hapus sama dengan URL detail (/arsip/1, /pegawai/1), jadi tombol dikenali lewat atribut title.

    public function test_akun_divisi_tidak_melihat_tombol_edit_dan_hapus_arsip_tetapi_melihat_tombol_tambah(): void
    {
        $this->actingAs($this->keu1)
            ->get(route('archives.index'))
            ->assertOk()
            ->assertDontSee('title="Edit"', false)
            ->assertDontSee('title="Hapus"', false)
            ->assertDontSee(route('archives.edit', $this->arsip), false)
            ->assertSee('Tambah Arsip');

        $this->actingAs($this->keu1)
            ->get(route('archives.show', $this->arsip))
            ->assertOk()
            ->assertDontSee(route('archives.edit', $this->arsip), false)
            ->assertSee('Unduh');
    }

    public function test_superadmin_melihat_tombol_edit_dan_hapus_arsip(): void
    {
        $this->actingAs($this->admin)
            ->get(route('archives.index'))
            ->assertOk()
            ->assertSee('title="Edit"', false)
            ->assertSee('title="Hapus"', false)
            ->assertSee(route('archives.edit', $this->arsip), false);

        $this->actingAs($this->admin)
            ->get(route('archives.show', $this->arsip))
            ->assertSee(route('archives.edit', $this->arsip), false);
    }

    public function test_akun_divisi_tidak_melihat_tombol_edit_dan_hapus_pegawai_tetapi_melihat_tombol_tambah(): void
    {
        $this->actingAs($this->keu1)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertDontSee('title="Edit"', false)
            ->assertDontSee('title="Hapus"', false)
            ->assertDontSee(route('employees.edit', $this->pegawaiKosong), false)
            ->assertSee('Tambah Pegawai')
            ->assertSee(route('archives.create', ['employee' => $this->pegawaiKosong->id]), false);

        $this->actingAs($this->keu1)
            ->get(route('employees.show', $this->pegawaiKosong))
            ->assertOk()
            ->assertDontSee(route('employees.edit', $this->pegawaiKosong), false);
    }

    public function test_superadmin_melihat_tombol_edit_dan_hapus_pegawai(): void
    {
        $this->actingAs($this->admin)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('title="Edit"', false)
            ->assertSee('title="Hapus"', false)
            ->assertSee(route('employees.edit', $this->pegawaiKosong), false);

        $this->actingAs($this->admin)
            ->get(route('employees.show', $this->pegawaiKosong))
            ->assertSee(route('employees.edit', $this->pegawaiKosong), false);
    }

    public function test_dashboard_akun_divisi_menampilkan_tombol_tambah_arsip(): void
    {
        $this->actingAs($this->keu1)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tambah Arsip')
            ->assertSee(route('archives.create', ['employee' => $this->pegawaiKosong->id]), false);
    }

    // ================================================================ kolom pegawai (pencarian)

    public function test_form_arsip_memuat_kolom_pegawai_yang_dapat_dicari(): void
    {
        $this->buatPegawai($this->keuangan, ['nama' => 'Cari Saya', 'nip' => '199901012020011001']);

        $this->actingAs($this->keu1)
            ->get(route('archives.create'))
            ->assertOk()
            ->assertSee('id="employee_id"', false)
            ->assertSee('vendor/select2/js/select2.min.js', false)
            ->assertSee('data-nama="Cari Saya"', false)
            ->assertSee('data-nip="199901012020011001"', false);
    }
}
