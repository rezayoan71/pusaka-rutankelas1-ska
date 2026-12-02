<?php

namespace App\Http\Controllers;

use App\Http\Requests\ArchiveRequest;
use App\Models\ActivityLog;
use App\Models\Archive;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Folder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ArchiveController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $keyword = $request->string('q')->trim()->toString();
        $like = '%' . addcslashes($keyword, '%_\\') . '%';
        $digits = preg_replace('/\D/', '', $keyword);

        // Archive sudah ter-scope otomatis ke divisi user (DivisionScope)
        $archives = Archive::query()
            ->with(['folder', 'division', 'uploader', 'employee'])
            ->withCount('files')
            ->when($keyword !== '', fn ($q) => $q->where(function ($w) use ($like, $digits) {
                $w->where('nama_pegawai', 'like', $like)
                    ->orWhere('nama_dokumen', 'like', $like);
                if ($digits !== '') {
                    $w->orWhereHas('employee', fn ($e) => $e->where('nip', 'like', "%{$digits}%"));
                }
            }))
            ->when($request->filled('folder'), fn ($q) => $q->where('folder_id', $request->integer('folder')))
            ->when($user->isSuperadmin() && $request->filled('division'),
                fn ($q) => $q->where('division_id', $request->integer('division')))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('archives.index', [
            'archives' => $archives,
            'folders' => Folder::orderBy('nama')->get(),
            'divisions' => $user->isSuperadmin() ? Division::orderBy('nama')->get() : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        $prefill = $request->filled('employee') ? Employee::find($request->integer('employee')) : null;

        return view('archives.create', [
            'folders' => Folder::orderBy('nama')->get(),
            'divisions' => $request->user()->isSuperadmin() ? Division::orderBy('nama')->get() : collect(),
            // Untuk user divisi, Employee otomatis hanya berisi pegawai divisinya
            'employees' => Employee::orderBy('nama')->get(),
            'prefillEmployee' => $prefill?->id,
            'prefillDivision' => $prefill?->division_id,
        ]);
    }

    public function store(ArchiveRequest $request): RedirectResponse
    {
        $user = $request->user();
        $divisionId = $user->isSuperadmin() ? $request->integer('division_id') : $user->division_id;
        $pegawai = Employee::withoutGlobalScopes()->findOrFail($request->integer('employee_id'));
        $stored = []; // path file yang sudah tersimpan, untuk dibersihkan jika gagal

        try {
            $archive = DB::transaction(function () use ($request, $divisionId, $pegawai, &$stored) {
                $archive = Archive::create([
                    'division_id' => $divisionId,
                    'folder_id' => $request->integer('folder_id'),
                    'employee_id' => $pegawai->id,
                    'nama_pegawai' => $pegawai->nama,
                    'nama_dokumen' => $request->input('nama_dokumen'),
                    'keterangan' => $request->input('keterangan'),
                ]);

                $this->simpanFileBaru($archive, $request, 0, $stored);

                return $archive;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($stored);
            throw $e;
        }

        $jumlah = count($request->file('files'));
        ActivityLog::catat('upload', "Upload {$jumlah} file: {$archive->nama_dokumen} - {$archive->nama_pegawai}", $archive);

        return redirect()->route('archives.show', $archive)
            ->with('success', "Arsip berhasil disimpan ({$jumlah} file).");
    }

    public function show(Archive $archive): View
    {
        Gate::authorize('view', $archive);

        $archive->load(['folder', 'division', 'uploader', 'employee', 'files']);

        return view('archives.show', compact('archive'));
    }

    public function edit(Archive $archive): View
    {
        Gate::authorize('update', $archive);

        $archive->load(['division', 'files']);

        return view('archives.edit', [
            'archive' => $archive,
            'folders' => Folder::orderBy('nama')->get(),
            'divisions' => collect(),
            // Hanya pegawai dari divisi arsip ini
            'employees' => Employee::where('division_id', $archive->division_id)->orderBy('nama')->get(),
        ]);
    }

    public function update(ArchiveRequest $request, Archive $archive): RedirectResponse
    {
        Gate::authorize('update', $archive);

        $archive->load('files');
        $pegawai = Employee::withoutGlobalScopes()->findOrFail($request->integer('employee_id'));

        // File lama yang ditandai hapus (hanya yang benar-benar milik arsip ini)
        $hapusIds = collect($request->input('hapus', []))->map(fn ($id) => (int) $id);
        $akanDihapus = $archive->files->whereIn('id', $hapusIds);
        $jumlahBaru = count($request->file('files', []));

        // Arsip harus tetap punya minimal 1 file
        if ($archive->files->count() - $akanDihapus->count() + $jumlahBaru < 1) {
            throw ValidationException::withMessages([
                'files' => 'Arsip harus memiliki minimal satu file PDF.',
            ]);
        }

        $stored = [];
        $hapusPath = [];

        try {
            DB::transaction(function () use ($request, $archive, $pegawai, $akanDihapus, &$stored, &$hapusPath) {
                $archive->update([
                    'folder_id' => $request->integer('folder_id'),
                    'employee_id' => $pegawai->id,
                    'nama_pegawai' => $pegawai->nama,
                    'nama_dokumen' => $request->input('nama_dokumen'),
                    'keterangan' => $request->input('keterangan'),
                ]);

                // Ubah judul file lama
                foreach ($archive->files as $file) {
                    if ($akanDihapus->contains('id', $file->id)) {
                        continue;
                    }
                    $judulBaru = $request->input("judul_lama.{$file->id}");
                    if ($judulBaru !== null && $judulBaru !== $file->judul_file) {
                        $file->update(['judul_file' => $judulBaru]);
                    }
                }

                // Hapus record file; file fisik dihapus setelah commit
                foreach ($akanDihapus as $file) {
                    $hapusPath[] = $file->path;
                    $file->deleteQuietly();
                }

                // Tambah file baru, lanjutkan nomor urut
                $urutan = (int) $archive->files()->max('urutan');
                $this->simpanFileBaru($archive, $request, $urutan, $stored);
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($stored);
            throw $e;
        }

        Storage::disk('local')->delete($hapusPath);

        ActivityLog::catat('edit', "Edit arsip: {$archive->nama_dokumen} - {$archive->nama_pegawai}"
            . " (+{$jumlahBaru} file, -{$akanDihapus->count()} file)", $archive);

        return redirect()->route('archives.show', $archive)
            ->with('success', 'Arsip berhasil diperbarui.');
    }

    public function destroy(Archive $archive): RedirectResponse
    {
        Gate::authorize('delete', $archive);

        $deskripsi = "Hapus arsip: {$archive->nama_dokumen} - {$archive->nama_pegawai}";
        $paths = $archive->files()->pluck('path')->all();
        $folderFisik = "arsip/{$archive->division_id}/{$archive->id}";

        // archive_files ikut terhapus lewat ON DELETE CASCADE
        DB::transaction(fn () => $archive->delete());

        $disk = Storage::disk('local');
        $disk->delete($paths);
        $disk->deleteDirectory($folderFisik);

        ActivityLog::catat('hapus', $deskripsi);

        return redirect()->route('archives.index')->with('success', 'Arsip berhasil dihapus.');
    }

    /**
     * Simpan file PDF dari form (files[] + judul[]) ke disk privat
     * dengan nama UUID, lalu buat record archive_files.
     */
    private function simpanFileBaru(Archive $archive, Request $request, int $urutanAwal, array &$stored): void
    {
        foreach ($request->file('files', []) as $i => $file) {
            $path = $file->storeAs(
                "arsip/{$archive->division_id}/{$archive->id}",
                Str::uuid() . '.pdf',
                'local'
            );
            $stored[] = $path;

            $archive->files()->create([
                'judul_file' => $request->input("judul.{$i}") ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'urutan' => $urutanAwal + $i + 1,
                'path' => $path,
                'nama_asli' => $file->getClientOriginalName(),
                'ukuran_kb' => (int) ceil($file->getSize() / 1024),
            ]);
        }
    }
}
