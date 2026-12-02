<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Folder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FolderController extends Controller
{
    public function index(): View
    {
        return view('admin.folders.index', [
            'folders' => Folder::withCount('archives')->orderBy('nama')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.folders.form', ['folder' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $nama = $this->validatedNama($request);

        $folder = Folder::create(['nama' => $nama, 'slug' => Str::slug($nama)]);
        ActivityLog::catat('tambah', "Tambah folder: {$folder->nama}", $folder);

        return redirect()->route('admin.folders.index')->with('success', 'Folder berhasil ditambahkan.');
    }

    public function edit(Folder $folder): View
    {
        return view('admin.folders.form', compact('folder'));
    }

    public function update(Request $request, Folder $folder): RedirectResponse
    {
        $nama = $this->validatedNama($request, $folder);
        $lama = $folder->nama;

        $folder->update(['nama' => $nama, 'slug' => Str::slug($nama)]);
        ActivityLog::catat('edit', "Ubah folder: {$lama} -> {$nama}", $folder);

        return redirect()->route('admin.folders.index')->with('success', 'Folder berhasil diperbarui.');
    }

    public function destroy(Folder $folder): RedirectResponse
    {
        if ($folder->archives()->exists()) {
            return back()->with('error', "Folder \"{$folder->nama}\" masih dipakai arsip dan tidak bisa dihapus.");
        }

        $nama = $folder->nama;
        $folder->delete();
        ActivityLog::catat('hapus', "Hapus folder: {$nama}");

        return redirect()->route('admin.folders.index')->with('success', 'Folder berhasil dihapus.');
    }

    private function validatedNama(Request $request, ?Folder $folder = null): string
    {
        $data = $request->validate([
            'nama' => [
                'required', 'string', 'max:100',
                function (string $attr, mixed $value, \Closure $fail) use ($folder) {
                    $dipakai = Folder::where('slug', Str::slug($value))
                        ->when($folder, fn ($q) => $q->whereKeyNot($folder->id))
                        ->exists();
                    if ($dipakai) {
                        $fail('Nama folder sudah dipakai.');
                    }
                },
            ],
        ], [], ['nama' => 'nama folder']);

        return trim($data['nama']);
    }
}
