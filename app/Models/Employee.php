<?php

namespace App\Models;

use App\Models\Scopes\DivisionScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Employee extends Model
{
    protected $fillable = ['division_id', 'nama', 'nip'];

    protected static function booted(): void
    {
        // User divisi hanya melihat pegawai divisinya; superadmin melihat semua
        static::addGlobalScope(new DivisionScope);

        // User divisi tidak boleh menambah pegawai ke divisi lain
        static::creating(function (Employee $pegawai) {
            $user = Auth::user();

            if ($user && ! $user->isSuperadmin()) {
                $pegawai->division_id = $user->division_id;
            }
        });
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function archives(): HasMany
    {
        return $this->hasMany(Archive::class);
    }

    /** 18 digit NIP ditampilkan dengan pola 8-6-1-3: 19900101 202001 1 001 */
    public function getNipFormatAttribute(): string
    {
        $nip = (string) $this->nip;

        if (strlen($nip) !== 18) {
            return $nip;
        }

        return substr($nip, 0, 8) . ' ' . substr($nip, 8, 6) . ' ' . substr($nip, 14, 1) . ' ' . substr($nip, 15, 3);
    }
}
