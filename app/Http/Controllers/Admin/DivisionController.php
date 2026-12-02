<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Division;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DivisionController extends Controller
{
    public function index(): View
    {
        return view('admin.divisions.index', [
            'divisions' => Division::withCount(['users', 'archives'])->orderBy('nama')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.divisions.form', ['division' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $nama = $this->validatedNama($request);

        $division = Division::create(['nama' => $nama, 'slug' => Str::slug($nama)]);
        ActivityLog::catat('tambah', "Tambah divisi: {$division->nama}", $division);

        return redirect()->route('admin.divisions.index')->with('success', 'Divisi berhasil ditambahkan.');
    }

    public function edit(Division $division): View
    {
        return view('admin.divisions.form', compact('division'));
    }

    public function update(Request $request, Division $division): RedirectResponse
    {
        $nama = $this->validatedNama($request, $division);
        $lama = $division->nama;

        $division->update(['nama' => $nama, 'slug' => Str::slug($nama)]);
        ActivityLog::catat('edit', "Ubah divisi: {$lama} -> {$nama}", $division);

        return redirect()->route('admin.divisions.index')->with('success', 'Divisi berhasil diperbarui.');
    }

    public function destroy(Division $division): RedirectResponse
    {
        if ($division->users()->exists() || $division->archives()->exists()) {
            return back()->with('error', "Divisi \"{$division->nama}\" masih memiliki akun atau arsip dan tidak bisa dihapus.");
        }

        $nama = $division->nama;
        $division->delete();
        ActivityLog::catat('hapus', "Hapus divisi: {$nama}");

        return redirect()->route('admin.divisions.index')->with('success', 'Divisi berhasil dihapus.');
    }

    private function validatedNama(Request $request, ?Division $division = null): string
    {
        $data = $request->validate([
            'nama' => [
                'required', 'string', 'max:100',
                function (string $attr, mixed $value, \Closure $fail) use ($division) {
                    $dipakai = Division::where('slug', Str::slug($value))
                        ->when($division, fn ($q) => $q->whereKeyNot($division->id))
                        ->exists();
                    if ($dipakai) {
                        $fail('Nama divisi sudah dipakai.');
                    }
                },
            ],
        ], [], ['nama' => 'nama divisi']);

        return trim($data['nama']);
    }
}
