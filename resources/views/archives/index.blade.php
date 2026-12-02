@extends('layouts.admin')

@section('title', 'Arsip')

@section('content')
<div class="card">
    <div class="card-header">
        <form method="GET" action="{{ route('archives.index') }}" class="form-inline">
            <input type="text" name="q" value="{{ request('q') }}" class="form-control mr-2 mb-1"
                   placeholder="Cari nama / NIP / dokumen">

            <select name="folder" class="form-control mr-2 mb-1">
                <option value="">Semua folder</option>
                @foreach($folders as $folder)
                    <option value="{{ $folder->id }}" @selected(request('folder') == $folder->id)>{{ $folder->nama }}</option>
                @endforeach
            </select>

            @if(auth()->user()->isSuperadmin())
                <select name="division" class="form-control mr-2 mb-1">
                    <option value="">Semua divisi</option>
                    @foreach($divisions as $divisi)
                        <option value="{{ $divisi->id }}" @selected(request('division') == $divisi->id)>{{ $divisi->nama }}</option>
                    @endforeach
                </select>
            @endif

            <button class="btn btn-primary mr-2 mb-1"><i class="fas fa-search"></i> Cari</button>
            @if(request()->hasAny(['q', 'folder', 'division']))
                <a href="{{ route('archives.index') }}" class="btn btn-default mb-1">Reset</a>
            @endif
        </form>

        <div class="card-tools">
            <a href="{{ route('archives.create') }}" class="btn btn-success btn-sm">
                <i class="fas fa-plus"></i> Tambah Arsip
            </a>
        </div>
    </div>

    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap">
            <thead>
            <tr>
                <th style="width:50px">No</th>
                <th>Nama Pegawai</th>
                <th>Nama Dokumen</th>
                <th>Folder</th>
                @if(auth()->user()->isSuperadmin())<th>Divisi</th>@endif
                <th class="text-center">File</th>
                <th>Diunggah</th>
                <th style="width:170px">Aksi</th>
            </tr>
            </thead>
            <tbody>
            @forelse($archives as $archive)
                <tr>
                    <td>{{ $archives->firstItem() + $loop->index }}</td>
                    <td>
                        {{ $archive->nama_pegawai }}
                        @if($archive->employee)<small class="text-muted d-block">{{ $archive->employee->nip_format }}</small>@endif
                    </td>
                    <td>{{ $archive->nama_dokumen }}</td>
                    <td><span class="badge badge-secondary">{{ $archive->folder->nama }}</span></td>
                    @if(auth()->user()->isSuperadmin())<td>{{ $archive->division->nama }}</td>@endif
                    <td class="text-center"><span class="badge badge-info">{{ $archive->files_count }}</span></td>
                    <td>
                        {{ $archive->created_at->format('d/m/Y') }}
                        <small class="text-muted d-block">{{ $archive->uploader?->name }}</small>
                    </td>
                    <td>
                        <a href="{{ route('archives.show', $archive) }}" class="btn btn-info btn-xs" title="Detail"><i class="fas fa-eye"></i></a>
                        @can('update', $archive)
                            <a href="{{ route('archives.edit', $archive) }}" class="btn btn-warning btn-xs" title="Edit"><i class="fas fa-edit"></i></a>
                        @endcan
                        @can('delete', $archive)
                            <form action="{{ route('archives.destroy', $archive) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Hapus arsip ini beserta seluruh file PDF-nya?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-xs" title="Hapus"><i class="fas fa-trash"></i></button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ auth()->user()->isSuperadmin() ? 8 : 7 }}" class="text-center text-muted py-4">
                        Belum ada arsip.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($archives->hasPages())
        <div class="card-footer">{{ $archives->links('pagination::bootstrap-4') }}</div>
    @endif
</div>
@endsection
