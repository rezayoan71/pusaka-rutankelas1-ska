<?php

namespace Tests\Concerns;

use App\Models\Archive;
use App\Models\ArchiveFile;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pembantu pembuatan data uji.
 *
 * PENTING: buat data (terutama arsip) SEBELUM memanggil actingAs(). Setelah user
 * non-superadmin login, model Archive otomatis memaksa division_id ke divisi user tersebut.
 */
trait MembuatData
{
    protected function buatDivisi(string $nama): Division
    {
        return Division::create(['nama' => $nama, 'slug' => Str::slug($nama)]);
    }

    protected function buatFolder(string $nama = 'Jabatan'): Folder
    {
        return Folder::create(['nama' => $nama, 'slug' => Str::slug($nama)]);
    }

    protected function buatUser(?Division $divisi = null, array $atribut = []): User
    {
        return User::create(array_merge([
            'name' => 'User ' . Str::random(5),
            'email' => Str::lower(Str::random(8)) . '@arsip.test',
            'password' => 'password',
            'role' => User::ROLE_USER,
            'division_id' => $divisi?->id,
            'is_active' => true,
        ], $atribut));
    }

    protected function buatSuperadmin(array $atribut = []): User
    {
        return $this->buatUser(null, array_merge([
            'role' => User::ROLE_SUPERADMIN,
            'division_id' => null,
        ], $atribut));
    }

    /** NIP 18 digit unik untuk data uji */
    protected function nipAcak(): string
    {
        static $urut = 0;
        $urut++;

        return '1990' . str_pad((string) $urut, 14, '0', STR_PAD_LEFT);
    }

    protected function buatPegawai(Division $divisi, array $atribut = []): Employee
    {
        return Employee::create(array_merge([
            'division_id' => $divisi->id,
            'nama' => 'Pegawai ' . Str::random(6),
            'nip' => $this->nipAcak(),
        ], $atribut));
    }

    /** Arsip beserta file PDF palsu di disk (pastikan Storage::fake('local') sudah dipanggil). */
    protected function buatArsip(
        Division $divisi,
        Folder $folder,
        User $pengunggah,
        array $atribut = [],
        int $jumlahFile = 1
    ): Archive {
        // Arsip selalu terhubung ke pegawai: pakai employee_id jika diberikan, jika tidak buat pegawai baru
        if (! isset($atribut['employee_id'])) {
            $pegawai = $this->buatPegawai(
                $divisi,
                isset($atribut['nama_pegawai']) ? ['nama' => $atribut['nama_pegawai']] : []
            );
            $atribut['employee_id'] = $pegawai->id;
            $atribut['nama_pegawai'] ??= $pegawai->nama;
        } else {
            $atribut['nama_pegawai'] ??= Employee::withoutGlobalScopes()->find($atribut['employee_id'])->nama;
        }

        $arsip = Archive::create(array_merge([
            'division_id' => $divisi->id,
            'folder_id' => $folder->id,
            'user_id' => $pengunggah->id,
            'nama_dokumen' => 'Dokumen ' . Str::random(6),
        ], $atribut));

        for ($i = 1; $i <= $jumlahFile; $i++) {
            $path = "arsip/{$divisi->id}/{$arsip->id}/" . Str::uuid() . '.pdf';
            Storage::disk('local')->put($path, "%PDF-1.4\n% berkas uji {$i}\n");

            ArchiveFile::create([
                'archive_id' => $arsip->id,
                'judul_file' => "Berkas {$i}",
                'urutan' => $i,
                'path' => $path,
                'nama_asli' => "berkas-{$i}.pdf",
                'ukuran_kb' => 1,
            ]);
        }

        return $arsip;
    }
}
