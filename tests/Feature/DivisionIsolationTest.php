<?php

namespace Tests\Feature;

use App\Models\Archive;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/**
 * Inti keamanan sistem: divisi tidak boleh melihat/mengubah data divisi lain.
 */
class DivisionIsolationTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private $keuangan;
    private $kesehatan;
    private Folder $folder;
    private User $keu1;
    private User $keu2;
    private User $kes1;
    private User $superadmin;
    private Archive $arsipKeu;
    private Archive $arsipKes;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->keuangan = $this->buatDivisi('Keuangan');
        $this->kesehatan = $this->buatDivisi('Kesehatan');
        $this->folder = $this->buatFolder('Kepangkatan');

        $this->keu1 = $this->buatUser($this->keuangan);
        $this->keu2 = $this->buatUser($this->keuangan);   // satu divisi, akun berbeda
        $this->kes1 = $this->buatUser($this->kesehatan);
        $this->superadmin = $this->buatSuperadmin();

        // Data dibuat sebelum actingAs (lihat catatan di trait MembuatData)
        $this->arsipKeu = $this->buatArsip($this->keuangan, $this->folder, $this->keu1, [
            'nama_pegawai' => 'Budi Keuangan',
            'nama_dokumen' => 'SK Keuangan',
        ]);
        $this->arsipKes = $this->buatArsip($this->kesehatan, $this->folder, $this->kes1, [
            'nama_pegawai' => 'Sari Kesehatan',
            'nama_dokumen' => 'SK Kesehatan',
        ]);
    }

    public function test_daftar_arsip_hanya_menampilkan_milik_divisi_sendiri(): void
    {
        $this->actingAs($this->keu1)
            ->get(route('archives.index'))
            ->assertOk()
            ->assertSee('Budi Keuangan')
            ->assertDontSee('Sari Kesehatan');
    }

    public function test_pencarian_tidak_membocorkan_arsip_divisi_lain(): void
    {
        $this->actingAs($this->keu1)
            ->get(route('archives.index', ['q' => 'Sari']))
            ->assertOk()
            ->assertDontSee('Sari Kesehatan')
            ->assertDontSee('Budi Keuangan');
    }

    public function test_tidak_bisa_membuka_detail_arsip_divisi_lain(): void
    {
        $this->actingAs($this->keu1)
            ->get(route('archives.show', $this->arsipKes))
            ->assertNotFound();
    }

    public function test_tidak_bisa_membuka_form_edit_arsip_divisi_lain(): void
    {
        $this->actingAs($this->keu1)
            ->get(route('archives.edit', $this->arsipKes))
            ->assertNotFound();
    }

    public function test_tidak_bisa_mengubah_arsip_divisi_lain(): void
    {
        $this->actingAs($this->keu1)
            ->put(route('archives.update', $this->arsipKes), [
                'folder_id' => $this->folder->id,
                'employee_id' => $this->arsipKes->employee_id,
                'nama_dokumen' => 'DIRETAS',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('archives', ['id' => $this->arsipKes->id, 'nama_pegawai' => 'Sari Kesehatan']);
        $this->assertDatabaseMissing('archives', ['nama_dokumen' => 'DIRETAS']);
    }

    public function test_tidak_bisa_menghapus_arsip_divisi_lain(): void
    {
        $file = $this->arsipKes->files()->first();

        $this->actingAs($this->keu1)
            ->delete(route('archives.destroy', $this->arsipKes))
            ->assertNotFound();

        $this->assertDatabaseHas('archives', ['id' => $this->arsipKes->id]);
        Storage::disk('local')->assertExists($file->path);
    }

    public function test_tidak_bisa_melihat_atau_mengunduh_pdf_divisi_lain(): void
    {
        $fileKes = $this->arsipKes->files()->first();

        $this->actingAs($this->keu1)
            ->get(route('archives.files.show', [$this->arsipKes, $fileKes]))
            ->assertNotFound();

        $this->actingAs($this->keu1)
            ->get(route('archives.files.download', [$this->arsipKes, $fileKes]))
            ->assertNotFound();
    }

    public function test_id_file_divisi_lain_tidak_bisa_dipakai_lewat_arsip_sendiri(): void
    {
        $fileKes = $this->arsipKes->files()->first();

        // Arsip milik sendiri + ID file milik divisi lain
        $this->actingAs($this->keu1)
            ->get(route('archives.files.show', [$this->arsipKeu, $fileKes]))
            ->assertNotFound();
    }

    public function test_akun_lain_di_divisi_yang_sama_dapat_melihat_arsip_rekannya(): void
    {
        $file = $this->arsipKeu->files()->first();

        $this->actingAs($this->keu2)
            ->get(route('archives.show', $this->arsipKeu))
            ->assertOk()
            ->assertSee('Budi Keuangan');

        $this->actingAs($this->keu2)
            ->get(route('archives.files.show', [$this->arsipKeu, $file]))
            ->assertOk();
    }

    public function test_superadmin_dapat_melihat_arsip_semua_divisi(): void
    {
        $this->actingAs($this->superadmin)
            ->get(route('archives.index'))
            ->assertOk()
            ->assertSee('Budi Keuangan')
            ->assertSee('Sari Kesehatan');

        $this->actingAs($this->superadmin)
            ->get(route('archives.show', $this->arsipKes))
            ->assertOk();
    }

    public function test_user_tidak_bisa_menyimpan_arsip_ke_divisi_lain(): void
    {
        $this->actingAs($this->keu1)->post(route('archives.store'), [
            'division_id' => $this->kesehatan->id, // dicoba dipalsukan
            'folder_id' => $this->folder->id,
            'employee_id' => $this->arsipKeu->employee_id,
            'nama_dokumen' => 'Dokumen X',
            'judul' => ['Tahun 1'],
            'files' => [UploadedFile::fake()->create('x.pdf', 50, 'application/pdf')],
        ]);

        $arsip = Archive::withoutGlobalScopes()->where('nama_dokumen', 'Dokumen X')->firstOrFail();
        $this->assertSame($this->keuangan->id, $arsip->division_id);
    }

    public function test_jumlah_arsip_di_dashboard_sesuai_divisi(): void
    {
        $this->actingAs($this->keu1)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalArsip', 1);

        $this->actingAs($this->superadmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalArsip', 2);
    }

    public function test_user_biasa_tidak_bisa_membuka_halaman_admin(): void
    {
        $this->actingAs($this->keu1);

        foreach ([
            'admin.folders.index', 'admin.folders.create',
            'admin.divisions.index', 'admin.divisions.create',
            'admin.users.index', 'admin.users.create',
            'admin.logs.index',
        ] as $nama) {
            $this->get(route($nama))->assertForbidden();
        }
    }

    public function test_superadmin_dapat_membuka_halaman_admin(): void
    {
        $this->actingAs($this->superadmin);

        foreach (['admin.folders.index', 'admin.divisions.index', 'admin.users.index', 'admin.logs.index'] as $nama) {
            $this->get(route($nama))->assertOk();
        }
    }
}
