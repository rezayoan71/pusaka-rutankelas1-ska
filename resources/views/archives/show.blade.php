@extends('layouts.admin')

@section('title', 'Detail Arsip')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">{{ $archive->nama_dokumen }}</h3>
        <div class="card-tools">
            @can('update', $archive)
                <a href="{{ route('archives.edit', $archive) }}" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</a>
            @endcan
            <a href="{{ route('archives.index') }}" class="btn btn-default btn-sm">Kembali</a>
        </div>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Nama Pegawai</dt>
            <dd class="col-sm-9">
                @if($archive->employee)
                    <a href="{{ route('employees.show', $archive->employee) }}">{{ $archive->nama_pegawai }}</a>
                @else
                    {{ $archive->nama_pegawai }}
                @endif
            </dd>
            <dt class="col-sm-3">NIP</dt><dd class="col-sm-9">{{ $archive->employee?->nip_format ?? '-' }}</dd>
            <dt class="col-sm-3">Folder</dt><dd class="col-sm-9">{{ $archive->folder->nama }}</dd>
            <dt class="col-sm-3">Divisi</dt><dd class="col-sm-9">{{ $archive->division->nama }}</dd>
            <dt class="col-sm-3">Keterangan</dt><dd class="col-sm-9">{{ $archive->keterangan ?: '-' }}</dd>
            <dt class="col-sm-3">Diunggah oleh</dt>
            <dd class="col-sm-9">{{ $archive->uploader?->name }} &middot; {{ $archive->created_at->format('d/m/Y H:i') }}</dd>
        </dl>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">File PDF ({{ $archive->files->count() }})</h3></div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover">
            <thead><tr><th style="width:50px">No</th><th>Judul</th><th>Nama Asli</th><th>Ukuran</th><th style="width:150px">Aksi</th></tr></thead>
            <tbody>
            @foreach($archive->files as $file)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $file->judul_file }}</td>
                    <td><i class="far fa-file-pdf text-danger"></i> {{ $file->nama_asli }}</td>
                    <td>{{ number_format($file->ukuran_kb) }} KB</td>
                    <td>
                        <a href="{{ route('archives.files.show', [$archive, $file]) }}" target="_blank" class="btn btn-info btn-xs"><i class="fas fa-eye"></i> Lihat</a>
                        <a href="{{ route('archives.files.download', [$archive, $file]) }}" class="btn btn-default btn-xs"><i class="fas fa-download"></i> Unduh</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
