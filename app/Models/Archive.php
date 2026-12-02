<?php

namespace App\Models;

use App\Models\Scopes\DivisionScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Archive extends Model
{
    protected $fillable = [
        'division_id', 'folder_id', 'employee_id', 'user_id',
        'nama_pegawai', 'nama_dokumen', 'keterangan',
    ];

    protected static function booted(): void
    {
        // Setiap query otomatis dibatasi ke divisi user (kecuali superadmin)
        static::addGlobalScope(new DivisionScope);

        // Isi otomatis divisi & pengunggah dari user yang sedang login
        static::creating(function (Archive $archive) {
            $user = Auth::user();

            if ($user) {
                $archive->user_id ??= $user->id;

                if (! $user->isSuperadmin()) {
                    // user divisi tidak boleh menyimpan ke divisi lain
                    $archive->division_id = $user->division_id;
                }
            }
        });
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(ArchiveFile::class)->orderBy('urutan');
    }
}
