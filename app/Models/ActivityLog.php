<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class ActivityLog extends Model
{
    public const UPDATED_AT = null; // log hanya dicatat, tidak diubah

    protected $fillable = [
        'user_id', 'division_id', 'aksi', 'objek_tipe', 'objek_id',
        'deskripsi', 'ip_address', 'user_agent',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    /**
     * Pakai: ActivityLog::catat('upload', 'Upload 3 file: Kenaikan Gaji - Budi', $archive);
     */
    public static function catat(string $aksi, string $deskripsi, ?Model $objek = null, ?User $user = null): self
    {
        $user ??= Auth::user();

        return static::create([
            'user_id' => $user?->id,
            'division_id' => $user?->division_id,
            'aksi' => $aksi,
            'objek_tipe' => $objek ? class_basename($objek) : null,
            'objek_id' => $objek?->getKey(),
            'deskripsi' => $deskripsi,
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 255),
        ]);
    }
}
