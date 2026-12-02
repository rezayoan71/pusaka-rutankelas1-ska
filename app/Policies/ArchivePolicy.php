<?php

namespace App\Policies;

use App\Models\Archive;
use App\Models\User;

/**
 * Lapis kedua setelah DivisionScope.
 *
 * - Lihat/unduh : superadmin (semua) atau user divisi (arsip divisinya sendiri)
 * - Tambah      : semua akun yang login (divisi otomatis dipaksa ke divisi akun)
 * - Edit/hapus  : HANYA superadmin
 */
class ArchivePolicy
{
    public function view(User $user, Archive $archive): bool
    {
        return $user->isSuperadmin() || $user->division_id === $archive->division_id;
    }

    public function update(User $user, Archive $archive): bool
    {
        return $user->isSuperadmin();
    }

    public function delete(User $user, Archive $archive): bool
    {
        return $user->isSuperadmin();
    }
}
