<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Membatasi query hanya ke data divisi milik user yang login.
 * Superadmin melewati scope ini. Di luar request web (artisan, seeder,
 * queue) tidak ada user login sehingga scope tidak aktif.
 */
class DivisionScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if (! $user || $user->isSuperadmin()) {
            return;
        }

        $builder->where($model->getTable() . '.division_id', $user->division_id);
    }
}
