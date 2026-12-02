<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

/**
 * - Lihat       : superadmin (semua) atau user divisi (pegawai divisinya sendiri)
 * - Tambah      : semua akun yang login (divisi dipaksa ke divisi akun, lihat model Employee)
 * - Edit/hapus  : HANYA superadmin
 */
class EmployeePolicy
{
    public function view(User $user, Employee $pegawai): bool
    {
        return $user->isSuperadmin() || $user->division_id === $pegawai->division_id;
    }

    public function update(User $user, Employee $pegawai): bool
    {
        return $user->isSuperadmin();
    }

    public function delete(User $user, Employee $pegawai): bool
    {
        return $user->isSuperadmin();
    }
}
