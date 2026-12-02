<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Division;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = trim((string) $request->input('q', ''));
        $like = '%' . addcslashes($keyword, '%_\\') . '%';

        $users = User::with('division')
            ->when($keyword !== '', fn ($q) => $q->where(
                fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)
            ))
            ->when($request->filled('division'), fn ($q) => $q->where('division_id', $request->integer('division')))
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->input('role')))
            ->orderBy('role')->orderBy('name')
            ->paginate(15)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'divisions' => Division::orderBy('nama')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', [
            'user' => null,
            'divisions' => Division::orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $user = User::create($data);
        ActivityLog::catat('tambah', "Tambah user: {$user->name} ({$user->email})", $user);

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'user' => $user,
            'divisions' => Division::orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        // Tidak boleh mengubah role / status akun sendiri
        if ($user->is($request->user())) {
            $data['role'] = $user->role;
            $data['is_active'] = true;
        }

        // Harus selalu ada minimal 1 superadmin aktif
        $kehilanganSuperadmin = $user->isSuperadmin() && $user->is_active
            && ($data['role'] !== User::ROLE_SUPERADMIN || ! $data['is_active']);

        if ($kehilanganSuperadmin && $this->jumlahSuperadminAktif() <= 1) {
            return back()->withInput()->with('error', 'Harus ada minimal satu superadmin aktif.');
        }

        if ($data['role'] === User::ROLE_SUPERADMIN) {
            $data['division_id'] = null;
        }

        $user->update($data);
        ActivityLog::catat('edit', "Ubah user: {$user->name} ({$user->email})", $user);

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil diperbarui.');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        if ($user->isSuperadmin() && $user->is_active && $this->jumlahSuperadminAktif() <= 1) {
            return back()->with('error', 'Harus ada minimal satu superadmin aktif.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        $aksi = $user->is_active ? 'aktifkan' : 'nonaktifkan';
        ActivityLog::catat($aksi, ucfirst($aksi) . " user: {$user->name} ({$user->email})", $user);

        return back()->with('success', 'Status akun diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->isSuperadmin() && $user->is_active && $this->jumlahSuperadminAktif() <= 1) {
            return back()->with('error', 'Harus ada minimal satu superadmin aktif.');
        }

        if ($user->archives()->exists()) {
            return back()->with('error', 'Akun ini sudah pernah mengunggah arsip. Nonaktifkan saja, jangan dihapus.');
        }

        $deskripsi = "Hapus user: {$user->name} ({$user->email})";
        $user->delete(); // riwayat log tetap ada (user_id menjadi null)
        ActivityLog::catat('hapus', $deskripsi);

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil dihapus.');
    }

    private function jumlahSuperadminAktif(): int
    {
        return User::where('role', User::ROLE_SUPERADMIN)->where('is_active', true)->count();
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in([User::ROLE_SUPERADMIN, User::ROLE_USER])],
            'division_id' => [
                Rule::requiredIf($request->input('role') === User::ROLE_USER),
                'nullable', 'integer', 'exists:divisions,id',
            ],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ], [
            'division_id.required' => 'Pilih divisi untuk akun user.',
        ], [
            'name' => 'nama',
            'division_id' => 'divisi',
        ]);

        $data['is_active'] = $request->boolean('is_active');

        if (empty($data['password'])) {
            unset($data['password']); // saat edit: kosong = password tidak diubah
        }

        if ($data['role'] === User::ROLE_SUPERADMIN) {
            $data['division_id'] = null;
        }

        return $data;
    }
}
