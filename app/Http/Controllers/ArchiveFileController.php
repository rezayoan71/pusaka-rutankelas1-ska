<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Archive;
use App\Models\ArchiveFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArchiveFileController extends Controller
{
    /** Tampilkan PDF di browser */
    public function show(Archive $archive, ArchiveFile $file): StreamedResponse
    {
        Gate::authorize('view', $archive);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($file->path), 404);

        ActivityLog::catat('lihat', "Lihat file: {$file->judul_file} ({$archive->nama_pegawai})", $file);

        return $disk->response($file->path, $file->nama_asli, ['Content-Type' => 'application/pdf'], 'inline');
    }

    /** Unduh PDF */
    public function download(Archive $archive, ArchiveFile $file): StreamedResponse
    {
        Gate::authorize('view', $archive);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($file->path), 404);

        ActivityLog::catat('unduh', "Unduh file: {$file->judul_file} ({$archive->nama_pegawai})", $file);

        return $disk->download($file->path, $file->nama_asli, ['Content-Type' => 'application/pdf']);
    }
}
