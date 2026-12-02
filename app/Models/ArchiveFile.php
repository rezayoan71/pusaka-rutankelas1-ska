<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ArchiveFile extends Model
{
    protected $fillable = [
        'archive_id', 'judul_file', 'urutan', 'path', 'nama_asli', 'ukuran_kb',
    ];

    protected static function booted(): void
    {
        // Hapus file fisik saat record dihapus (termasuk lewat cascade
        // dari Archive::delete() yang memakai model event).
        static::deleting(function (ArchiveFile $file) {
            Storage::disk('local')->delete($file->path);
        });
    }

    public function archive(): BelongsTo
    {
        return $this->belongsTo(Archive::class);
    }
}
