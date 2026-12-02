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

class ArchiveUploadTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private $divisi;
    private Folder $folder;
    private User $user;
    private Employee $pegawai;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->divisi = $this->buatDivisi('Keuangan');
        $this->folder = $this->buatFolder('Kenaikan Gaji');
        $this->user = $this->buatUser($this->divisi);
        $this->pegawai = $this->buatPegawai($this->divisi, ['nama' => 'Budi Santoso']);
        $this->admin = $this->buatSuperadmin();

    }

    private function pdf(string $nama = 'berkas.pdf', int $kb = 100): UploadedFile
    {
        return UploadedFile::fake()->create($nama, $kb, 'application/pdf');
    }

    private function dataDasar(array $tambahan = []): array
    {
        return array_merge([
            'folder_id' => $this->folder->id,
            'employee_id' => $this->pegawai->id,
            'nama_dokumen' => 'Kenaikan Gaji Berkala',
        ], $tambahan);
    }

    // ---------------------------------------------------------------- tambah

    public function test_upload_banyak_file_untuk_satu_nama(): void
    {
        $this->actingAs($this->user)->post(route('archives.store'), $this->dataDasar([
            'judul' => ['Tahun 1', 'Tahun 2', 'Tahun 3'],
            'files' => [$this->pdf('g1.pdf'), $this->pdf('g2.pdf'), $this->pdf('g3.pdf')],
        ]))->assertRedirect();

        $arsip = Archive::withoutGlobalScopes()->where('nama_pegawai', 'Budi Santoso')->firstOrFail();

        $this->assertSame($this->divisi->id, $arsip->division_id);
        $this->assertSame($this->user->id, $arsip->user_id);
        $this->assertCount(3, $arsip->files);
        $this->assertSame(['Tahun 1', 'Tahun 2', 'Tahun 3'], $arsip->files->pluck('judul_file')->all());
        $this->assertSame([1, 2, 3], $arsip->files->pluck('urutan')->all());
        $this->assertSame(['g1.pdf', 'g2.pdf', 'g3.pdf'], $arsip->files->pluck('nama_asli')->all());

        foreach ($arsip->files as $file) {
            Storage::disk('local')->assertExists($file->path);
            $this->assertStringStartsWith("arsip/{$this->divisi->id}/{$arsip->id}/", $file->path);
            $this->assertStringEndsWith('.pdf', $file->path);
        }

        $this->assertDatabaseHas('activity_logs', ['aksi' => 'upload', 'user_id' => $this->user->id]);
    }

    public function test_judul_kosong_diisi_dari_nama_file(): void
    {
        $this->actingAs($this->user)->post(route('archives.store'), $this->dataDasar([
            'judul' => [''],
            'files' => [$this->pdf('SK Kenaikan 2024.pdf')],
        ]));

        $arsip = Archive::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('SK Kenaikan 2024', $arsip->files->first()->judul_file);
    }

    public function test_file_selain_pdf_ditolak(): void
    {
        $this->actingAs($this->user)->post(route('archives.store'), $this->dataDasar([
            'judul' => ['Aneh'],
            'files' => [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')],
        ]))->assertSessionHasErrors('files.0');

        $this->assertDatabaseCount('archives', 0);
        $this->assertDatabaseCount('archive_files', 0);
    }

    public function test_file_lebih_dari_3mb_ditolak_dan_tepat_3mb_diterima(): void
    {
        $this->actingAs($this->user)->post(route('archives.store'), $this->dataDasar([
            'judul' => ['Besar'],
            'files' => [$this->pdf('besar.pdf', 3073)],
        ]))->assertSessionHasErrors('files.0');

        $this->assertDatabaseCount('archives', 0);

        $this->actingAs($this->user)->post(route('archives.store'), $this->dataDasar([
            'judul' => ['Pas'],
            'files' => [$this->pdf('pas.pdf', 3072)],
        ]))->assertSessionDoesntHaveErrors();

        $this->assertDatabaseCount('archives', 1);
    }

    public function test_satu_file_gagal_membatalkan_seluruh_upload(): void
    {
        $this->actingAs($this->user)->post(route('archives.store'), $this->dataDasar([
            'judul' => ['OK', 'Gagal'],
            'files' => [$this->pdf('ok.pdf'), UploadedFile::fake()->create('rusak.txt', 10, 'text/plain')],
        ]))->assertSessionHasErrors();

        $this->assertDatabaseCount('archives', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_minimal_satu_file_wajib_diunggah(): void
    {
        $this->actingAs($this->user)
            ->post(route('archives.store'), $this->dataDasar())
            ->assertSessionHasErrors('files');

        $this->assertDatabaseCount('archives', 0);
    }

    public function test_data_wajib_diisi(): void
    {
        $this->actingAs($this->user)->post(route('archives.store'), [
            'judul' => ['X'],
            'files' => [$this->pdf()],
        ])->assertSessionHasErrors(['folder_id', 'employee_id', 'nama_dokumen']);
    }

    public function test_superadmin_wajib_memilih_divisi_saat_menambah_arsip(): void
    {
        $admin = $this->buatSuperadmin();

        $this->actingAs($admin)->post(route('archives.store'), $this->dataDasar([
            'judul' => ['Tahun 1'],
            'files' => [$this->pdf()],
        ]))->assertSessionHasErrors('division_id');

        $this->actingAs($admin)->post(route('archives.store'), $this->dataDasar([
            'division_id' => $this->divisi->id,
            'judul' => ['Tahun 1'],
            'files' => [$this->pdf()],
        ]))->assertSessionDoesntHaveErrors();

        $arsip = Archive::withoutGlobalScopes()->firstOrFail();
        $this->assertSame($this->divisi->id, $arsip->division_id);
        $this->assertSame($admin->id, $arsip->user_id);
    }

    public function test_pegawai_dari_divisi_lain_ditolak(): void
    {
        $lain = $this->buatDivisi('Kesehatan');
        $pegawaiLain = $this->buatPegawai($lain, ['nama' => 'Orang Lain']);

        $this->actingAs($this->user)->post(route('archives.store'), $this->dataDasar([
            'employee_id' => $pegawaiLain->id,
            'judul' => ['Tahun 1'],
            'files' => [$this->pdf()],
        ]))->assertSessionHasErrors('employee_id');

        $this->assertDatabaseCount('archives', 0);
    }

    public function test_pegawai_wajib_dipilih_dan_harus_ada(): void
    {
        $data = $this->dataDasar(['judul' => ['T1'], 'files' => [$this->pdf()]]);

        unset($data['employee_id']);
        $this->actingAs($this->user)->post(route('archives.store'), $data)->assertSessionHasErrors('employee_id');

        $data['employee_id'] = 999999;
        $this->actingAs($this->user)->post(route('archives.store'), $data)->assertSessionHasErrors('employee_id');

        $this->assertDatabaseCount('archives', 0);
    }

    public function test_superadmin_hanya_boleh_memilih_pegawai_dari_divisi_yang_dipilih(): void
    {
        $admin = $this->buatSuperadmin();
        $lain = $this->buatDivisi('Kesehatan');
        $pegawaiLain = $this->buatPegawai($lain);

        // Divisi Keuangan dipilih, tetapi pegawai milik Kesehatan
        $this->actingAs($admin)->post(route('archives.store'), $this->dataDasar([
            'division_id' => $this->divisi->id,
            'employee_id' => $pegawaiLain->id,
            'judul' => ['T1'],
            'files' => [$this->pdf()],
        ]))->assertSessionHasErrors('employee_id');

        // Divisi dan pegawai cocok
        $this->actingAs($admin)->post(route('archives.store'), $this->dataDasar([
            'division_id' => $lain->id,
            'employee_id' => $pegawaiLain->id,
            'judul' => ['T1'],
            'files' => [$this->pdf()],
        ]))->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('archives', ['division_id' => $lain->id, 'employee_id' => $pegawaiLain->id]);
    }

    public function test_edit_tidak_bisa_memindahkan_arsip_ke_pegawai_divisi_lain(): void
    {
        $arsip = $this->buatArsip($this->divisi, $this->folder, $this->user);
        $pegawaiLain = $this->buatPegawai($this->buatDivisi('Kesehatan'));

        $this->actingAs($this->admin)->put(route('archives.update', $arsip), [
            'folder_id' => $this->folder->id,
            'employee_id' => $pegawaiLain->id,
            'nama_dokumen' => 'X',
        ])->assertSessionHasErrors('employee_id');

        $this->assertDatabaseHas('archives', ['id' => $arsip->id, 'employee_id' => $arsip->employee_id]);
    }

    // ------------------------------------------------------- lihat & unduh

    public function test_pdf_dapat_dilihat_dan_diunduh_dan_tercatat(): void
    {
        $arsip = $this->buatArsip($this->divisi, $this->folder, $this->user);
        $file = $arsip->files->first();

        $lihat = $this->actingAs($this->user)
            ->get(route('archives.files.show', [$arsip, $file]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('inline', $lihat->headers->get('Content-Disposition'));

        $unduh = $this->actingAs($this->user)
            ->get(route('archives.files.download', [$arsip, $file]))
            ->assertOk();
        $this->assertStringContainsString('attachment', $unduh->headers->get('Content-Disposition'));

        $this->assertDatabaseHas('activity_logs', ['aksi' => 'lihat', 'user_id' => $this->user->id]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'unduh', 'user_id' => $this->user->id]);
    }

    public function test_file_fisik_hilang_menghasilkan_404(): void
    {
        $arsip = $this->buatArsip($this->divisi, $this->folder, $this->user);
        $file = $arsip->files->first();
        Storage::disk('local')->delete($file->path);

        $this->actingAs($this->user)
            ->get(route('archives.files.show', [$arsip, $file]))
            ->assertNotFound();
    }

    // ----------------------------------------------------------------- edit

    public function test_edit_data_ubah_judul_hapus_file_dan_tambah_file_baru(): void
    {
        $arsip = $this->buatArsip($this->divisi, $this->folder, $this->user, [
            'nama_pegawai' => 'Lama',
        ], 2);
        [$f1, $f2] = [$arsip->files[0], $arsip->files[1]];

        $this->actingAs($this->admin)->put(route('archives.update', $arsip), [
            'folder_id' => $this->folder->id,
            'employee_id' => $this->pegawai->id,
            'nama_dokumen' => 'Dokumen Baru',
            'judul_lama' => [$f1->id => 'Judul Diubah', $f2->id => $f2->judul_file],
            'hapus' => [$f2->id],
            'judul' => ['Tambahan'],
            'files' => [$this->pdf('tambahan.pdf')],
        ])->assertRedirect(route('archives.show', $arsip));

        $this->assertDatabaseHas('archives', [
            'id' => $arsip->id,
            'employee_id' => $this->pegawai->id,
            'nama_pegawai' => 'Budi Santoso', // salinan nama ikut pegawai yang dipilih
        ]);
        $this->assertDatabaseHas('archive_files', ['id' => $f1->id, 'judul_file' => 'Judul Diubah']);

        // File yang dihapus: record dan file fisik hilang
        $this->assertDatabaseMissing('archive_files', ['id' => $f2->id]);
        Storage::disk('local')->assertMissing($f2->path);
        Storage::disk('local')->assertExists($f1->path);

        // File baru bertambah, nomor urut melanjutkan
        $arsip = Archive::withoutGlobalScopes()->find($arsip->id);
        $this->assertCount(2, $arsip->files);
        $baru = $arsip->files->firstWhere('judul_file', 'Tambahan');
        $this->assertNotNull($baru);
        $this->assertSame(2, $baru->urutan);
        Storage::disk('local')->assertExists($baru->path);

        $this->assertDatabaseHas('activity_logs', ['aksi' => 'edit', 'user_id' => $this->admin->id]);
    }

    public function test_tidak_boleh_menghapus_semua_file_tanpa_menambah_yang_baru(): void
    {
        $arsip = $this->buatArsip($this->divisi, $this->folder, $this->user);
        $file = $arsip->files->first();

        $this->actingAs($this->admin)->put(route('archives.update', $arsip), [
            'folder_id' => $this->folder->id,
            'employee_id' => $this->pegawai->id,
            'nama_dokumen' => 'Tetap',
            'judul_lama' => [$file->id => $file->judul_file],
            'hapus' => [$file->id],
        ])->assertSessionHasErrors('files');

        $this->assertDatabaseHas('archive_files', ['id' => $file->id]);
        Storage::disk('local')->assertExists($file->path);
    }

    public function test_hapus_tidak_bisa_menyentuh_file_milik_arsip_lain(): void
    {
        $arsipA = $this->buatArsip($this->divisi, $this->folder, $this->user, [], 2);
        $arsipB = $this->buatArsip($this->divisi, $this->folder, $this->user, [], 1);
        $fileB = $arsipB->files->first();

        $this->actingAs($this->admin)->put(route('archives.update', $arsipA), [
            'folder_id' => $this->folder->id,
            'employee_id' => $arsipA->employee_id,
            'nama_dokumen' => $arsipA->nama_dokumen,
            'hapus' => [$fileB->id],   // ID file arsip lain
        ]);

        $this->assertDatabaseHas('archive_files', ['id' => $fileB->id]);
        Storage::disk('local')->assertExists($fileB->path);
    }

    // ---------------------------------------------------------------- hapus

    public function test_hapus_arsip_menghapus_record_file_dan_berkas_fisik(): void
    {
        $arsip = $this->buatArsip($this->divisi, $this->folder, $this->user, [], 3);
        $paths = $arsip->files->pluck('path')->all();

        $this->actingAs($this->admin)
            ->delete(route('archives.destroy', $arsip))
            ->assertRedirect(route('archives.index'));

        $this->assertDatabaseMissing('archives', ['id' => $arsip->id]);
        $this->assertDatabaseCount('archive_files', 0); // ON DELETE CASCADE

        foreach ($paths as $path) {
            Storage::disk('local')->assertMissing($path);
        }

        $this->assertDatabaseHas('activity_logs', ['aksi' => 'hapus', 'user_id' => $this->admin->id]);
    }
}
