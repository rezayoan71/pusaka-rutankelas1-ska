<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Archive;
use App\Models\Division;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $keyword = trim((string) $request->input('q', ''));
        $like = '%' . addcslashes($keyword, '%_\\') . '%';
        $digits = preg_replace('/\D/', '', $keyword);

        // Employee sudah ter-scope otomatis ke divisi user (DivisionScope)
        $employees = Employee::query()
            ->with('division')
            ->withCount('archives')
            ->when($keyword !== '', fn ($q) => $q->where(function ($w) use ($like, $digits) {
                $w->where('nama', 'like', $like);
                if ($digits !== '') {
                    $w->orWhere('nip', 'like', "%{$digits}%");
                }
            }))
            ->when($user->isSuperadmin() && $request->filled('division'),
                fn ($q) => $q->where('division_id', $request->integer('division')))
            ->when($request->input('status') === 'kosong', fn ($q) => $q->doesntHave('archives'))
            ->orderBy('nama')
            ->paginate(15)
            ->withQueryString();

        return view('employees.index', [
            'employees' => $employees,
            'divisions' => $user->isSuperadmin() ? Division::orderBy('nama')->get() : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('employees.form', [
            'employee' => null,
            'divisions' => $request->user()->isSuperadmin() ? Division::orderBy('nama')->get() : collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validated($request);

        $divisionId = $user->isSuperadmin() ? (int) $data['division_id'] : $user->division_id;

        $pegawai = Employee::create([
            'division_id' => $divisionId,
            'nama' => $data['nama'],
            'nip' => $data['nip'],
        ]);

        ActivityLog::catat('tambah', "Tambah pegawai: {$pegawai->nama} (NIP {$pegawai->nip})", $pegawai);

        return redirect()->route('employees.index')->with('success', 'Pegawai berhasil ditambahkan.');
    }

    public function show(Employee $employee): View
    {
        Gate::authorize('view', $employee);

        $employee->load('division');

        return view('employees.show', [
            'employee' => $employee,
            'archives' => $employee->archives()->with('folder')->withCount('files')->latest()->get(),
        ]);
    }

    public function edit(Employee $employee): View
    {
        Gate::authorize('update', $employee);

        $employee->load('division');

        return view('employees.form', ['employee' => $employee, 'divisions' => collect()]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        Gate::authorize('update', $employee);

        $data = $this->validated($request, $employee);

        // Divisi tidak diubah di sini: arsip pegawai ini terikat pada divisinya
        $employee->update(['nama' => $data['nama'], 'nip' => $data['nip']]);

        // Jaga salinan nama di arsip tetap sama dengan nama pegawai
        Archive::withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->update(['nama_pegawai' => $employee->nama]);

        ActivityLog::catat('edit', "Ubah pegawai: {$employee->nama} (NIP {$employee->nip})", $employee);

        return redirect()->route('employees.index')->with('success', 'Data pegawai berhasil diperbarui.');
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        Gate::authorize('delete', $employee);

        if ($employee->archives()->exists()) {
            return back()->with('error', "Pegawai \"{$employee->nama}\" sudah memiliki arsip dan tidak bisa dihapus.");
        }

        $deskripsi = "Hapus pegawai: {$employee->nama} (NIP {$employee->nip})";
        $employee->delete();
        ActivityLog::catat('hapus', $deskripsi);

        return redirect()->route('employees.index')->with('success', 'Pegawai berhasil dihapus.');
    }

    private function validated(Request $request, ?Employee $employee = null): array
    {
        // NIP sering ditulis dengan spasi/titik; ambil angkanya saja sebelum validasi
        $request->merge(['nip' => preg_replace('/\D/', '', (string) $request->input('nip'))]);

        return $request->validate([
            'division_id' => [
                Rule::requiredIf(! $employee && $request->user()->isSuperadmin()),
                'nullable', 'integer', 'exists:divisions,id',
            ],
            'nama' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'digits:18', Rule::unique('employees', 'nip')->ignore($employee?->id)],
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'nip.digits' => 'NIP harus terdiri dari tepat 18 digit angka.',
            'nip.unique' => 'NIP sudah terdaftar.',
            'division_id.required' => 'Pilih divisi.',
        ], [
            'nama' => 'nama pegawai',
            'division_id' => 'divisi',
        ]);
    }
}
