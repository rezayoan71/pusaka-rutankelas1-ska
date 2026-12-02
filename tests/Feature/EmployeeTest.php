<?php

namespace Tests\Feature;

use App\Models\Archive;
use App\Models\Employee;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

class EmployeeTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private $keuangan;
    private $kesehatan;
    private Folder $folder;
    private User $keu1;
    private User $kes1;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->keuangan = $this->buatDivisi('Keuangan');
        $this->kesehatan = $this->buatDivisi('Kesehatan');
        $this->folder = $this->buatFolder('Kepangkatan');

        $this->keu1 = $this->buatUser($this->keuangan);
        $this->kes1 = $this->buatUser($this->kesehatan);
        $this->admin = $this->buatSuperadmin();
    }

    private function data(array $tambahan = []): array
    {
        return array_merge(['nama' => 'Budi Santoso', 'nip' => '199001012020011001'], $tambahan);
    }

    // ---------------------------------------------------------------- tambah

    public function test_user_divisi_menambah_pegawai_ke_divisinya_sendiri(): void
    {
        $this->actingAs($this->keu1)
            ->post(route('employees.store'), $this->data(['division_id' => $this->kesehatan->id])) // dicoba dipalsukan
            ->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('employees', [
            'nama' => 'Budi Santoso',
            'nip' => '199001012020011001',
            'division_id' => $this->keuangan->id,
        ]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'tambah', 'user_id' => $this->keu1->id]);
    }

    public function test_nip_harus_tepat_18_digit_angka(): void
    {
        $salah = ['12345678901234567', '1234567890123456789', 'abcdefghijklmnopqr', ''];

        foreach ($salah as $nip) {
            $this->actingAs($this->keu1)
                ->post(route('employees.store'), $this->data(['nip' => $nip]))
                ->assertSessionHasErrors('nip');
        }

        $this->assertDatabaseCount('employees', 0);
    }

    public function test_nip_dengan_spasi_dan_titik_dinormalkan_menjadi_angka(): void
    {
        $this->actingAs($this->keu1)
            ->post(route('employees.store'), $this->data(['nip' => '19900101 202001 1 001']))
            ->assertSessionDoesntHaveErrors();

        $this->actingAs($this->keu1)
            ->post(route('employees.store'), $this->data(['nama' => 'Sari', 'nip' => '1990.0202.2020.01.2.002']))
            ->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('employees', ['nip' => '199001012020011001']);
        $this->assertDatabaseHas('employees', ['nip' => '199002022020012002']);
    }

    public function test_nip_harus_unik_di_seluruh_divisi(): void
    {
        $this->buatPegawai($this->kesehatan, ['nip' => '199001012020011001']);

        $this->actingAs($this->keu1)
            ->post(route('employees.store'), $this->data())
            ->assertSessionHasErrors('nip');

        $this->assertDatabaseCount('employees', 1);
    }

    public function test_nama_wajib_diisi(): void
    {
        $this->actingAs($this->keu1)
            ->post(route('employees.store'), $this->data(['nama' => '']))
            ->assertSessionHasErrors('nama');
    }

    // ------------------------------------------------- pemisahan antar divisi

    public function test_user_hanya_melihat_pegawai_divisinya(): void
    {
        $this->buatPegawai($this->keuangan, ['nama' => 'Budi Keuangan']);
        $this->buatPegawai($this->kesehatan, ['nama' => 'Sari Kesehatan']);

        $this->actingAs($this->keu1)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Budi Keuangan')
            ->assertDontSee('Sari Kesehatan');
    }

    public function test_tidak_bisa_melihat_mengubah_atau_menghapus_pegawai_divisi_lain(): void
    {
        $pegawaiKes = $this->buatPegawai($this->kesehatan, ['nama' => 'Sari Kesehatan']);

        $this->actingAs($this->keu1);

        $this->get(route('employees.show', $pegawaiKes))->assertNotFound();
        $this->get(route('employees.edit', $pegawaiKes))->assertNotFound();
        $this->put(route('employees.update', $pegawaiKes), $this->data(['nama' => 'DIRETAS']))->assertNotFound();
        $this->delete(route('employees.destroy', $pegawaiKes))->assertNotFound();

        $this->assertDatabaseHas('employees', ['id' => $pegawaiKes->id, 'nama' => 'Sari Kesehatan']);
    }

    public function test_superadmin_menambah_pegawai_lintas_divisi_dan_wajib_memilih_divisi(): void
    {
        $this->actingAs($this->admin)
            ->post(route('employees.store'), $this->data())
            ->assertSessionHasErrors('division_id');

        $this->actingAs($this->admin)
            ->post(route('employees.store'), $this->data(['division_id' => $this->kesehatan->id]))
            ->assertRedirect(route('employees.index'));

        $this->actingAs($this->admin)
            ->post(route('employees.store'), $this->data([
                'nama' => 'Sari', 'nip' => '199202022020012002', 'division_id' => $this->keuangan->id,
            ]));

        $this->assertDatabaseHas('employees', ['nama' => 'Budi Santoso', 'division_id' => $this->kesehatan->id]);
        $this->assertDatabaseHas('employees', ['nama' => 'Sari', 'division_id' => $this->keuangan->id]);
    }

    public function test_superadmin_melihat_semua_dan_dapat_memfilter_per_divisi(): void
    {
        $this->buatPegawai($this->keuangan, ['nama' => 'Budi Keuangan']);
        $this->buatPegawai($this->kesehatan, ['nama' => 'Sari Kesehatan']);

        $this->actingAs($this->admin)
            ->get(route('employees.index'))
            ->assertSee('Budi Keuangan')
            ->assertSee('Sari Kesehatan');

        $this->actingAs($this->admin)
            ->get(route('employees.index', ['division' => $this->kesehatan->id]))
            ->assertSee('Sari Kesehatan')
            ->assertDontSee('Budi Keuangan');
    }

    // ------------------------------------------------------------- pencarian

    public function test_pencarian_berdasarkan_nama_dan_nip(): void
    {
        $this->buatPegawai($this->keuangan, ['nama' => 'Budi Keuangan', 'nip' => '199001012020011001']);
        $this->buatPegawai($this->keuangan, ['nama' => 'Ani Keuangan', 'nip' => '199505052021012002']);

        $this->actingAs($this->keu1)
            ->get(route('employees.index', ['q' => 'Ani']))
            ->assertSee('Ani Keuangan')
            ->assertDontSee('Budi Keuangan');

        // NIP boleh dicari dengan spasi seperti penulisan resmi
        $this->actingAs($this->keu1)
            ->get(route('employees.index', ['q' => '19900101 202001']))
            ->assertSee('Budi Keuangan')
            ->assertDontSee('Ani Keuangan');
    }

    public function test_filter_pegawai_belum_punya_arsip(): void
    {
        $berarsip = $this->buatPegawai($this->keuangan, ['nama' => 'Sudah Berarsip']);
        $this->buatPegawai($this->keuangan, ['nama' => 'Belum Berarsip']);
        $this->buatArsip($this->keuangan, $this->folder, $this->keu1, ['employee_id' => $berarsip->id]);

        $this->actingAs($this->keu1)
            ->get(route('employees.index', ['status' => 'kosong']))
            ->assertSee('Belum Berarsip')
            ->assertDontSee('Sudah Berarsip');
    }

    // ------------------------------------------------------ ubah dan hapus

    public function test_ubah_nama_menyinkronkan_nama_pada_arsip(): void
    {
        $pegawai = $this->buatPegawai($this->keuangan, ['nama' => 'Nama Lama']);
        $arsip = $this->buatArsip($this->keuangan, $this->folder, $this->keu1, ['employee_id' => $pegawai->id]);

        $this->actingAs($this->admin)
            ->put(route('employees.update', $pegawai), ['nama' => 'Nama Baru', 'nip' => $pegawai->nip])
            ->assertRedirect(route('employees.index'));

        $this->assertDatabaseHas('employees', ['id' => $pegawai->id, 'nama' => 'Nama Baru']);
        $this->assertDatabaseHas('archives', ['id' => $arsip->id, 'nama_pegawai' => 'Nama Baru']);
    }

    public function test_nip_milik_sendiri_tidak_dianggap_kembar_saat_ubah(): void
    {
        $pegawai = $this->buatPegawai($this->keuangan);

        $this->actingAs($this->admin)
            ->put(route('employees.update', $pegawai), ['nama' => 'Tetap', 'nip' => $pegawai->nip])
            ->assertSessionDoesntHaveErrors();
    }

    public function test_ubah_tidak_memindahkan_pegawai_ke_divisi_lain(): void
    {
        $pegawai = $this->buatPegawai($this->keuangan);

        $this->actingAs($this->admin)->put(route('employees.update', $pegawai), [
            'nama' => 'Tetap', 'nip' => $pegawai->nip, 'division_id' => $this->kesehatan->id,
        ]);

        $this->assertSame($this->keuangan->id, $pegawai->fresh()->division_id);
    }

    public function test_pegawai_yang_sudah_punya_arsip_tidak_bisa_dihapus(): void
    {
        $pegawai = $this->buatPegawai($this->keuangan);
        $this->buatArsip($this->keuangan, $this->folder, $this->keu1, ['employee_id' => $pegawai->id]);

        $this->actingAs($this->admin)
            ->delete(route('employees.destroy', $pegawai))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('employees', ['id' => $pegawai->id]);
    }

    public function test_pegawai_tanpa_arsip_dapat_dihapus(): void
    {
        $pegawai = $this->buatPegawai($this->keuangan);

        $this->actingAs($this->admin)
            ->delete(route('employees.destroy', $pegawai))
            ->assertRedirect(route('employees.index'));

        $this->assertDatabaseMissing('employees', ['id' => $pegawai->id]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'hapus', 'user_id' => $this->admin->id]);
    }

    public function test_halaman_detail_menampilkan_arsip_pegawai(): void
    {
        $pegawai = $this->buatPegawai($this->keuangan, ['nama' => 'Budi Detail']);
        $this->buatArsip($this->keuangan, $this->folder, $this->keu1, [
            'employee_id' => $pegawai->id,
            'nama_dokumen' => 'SK Pangkat Terakhir',
        ]);

        $this->actingAs($this->keu1)
            ->get(route('employees.show', $pegawai))
            ->assertOk()
            ->assertSee('Budi Detail')
            ->assertSee('SK Pangkat Terakhir');
    }

    public function test_halaman_tambah_arsip_dapat_diisi_otomatis_dari_pegawai(): void
    {
        $pegawai = $this->buatPegawai($this->keuangan, ['nama' => 'Budi Prefill']);

        $this->actingAs($this->admin)
            ->get(route('archives.create', ['employee' => $pegawai->id]))
            ->assertOk()
            ->assertViewHas('prefillEmployee', $pegawai->id);
    }
}
