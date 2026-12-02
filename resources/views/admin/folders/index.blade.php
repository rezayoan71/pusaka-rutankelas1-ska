@extends('layouts.admin')

@section('title', 'Folder')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar Folder</h3>
        <div class="card-tools">
            <a href="{{ route('admin.folders.create') }}" class="btn btn-success btn-sm"><i class="fas fa-plus"></i> Tambah Folder</a>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover">
            <thead><tr><th style="width:50px">No</th><th>Nama Folder</th><th class="text-center">Jumlah Arsip</th><th style="width:120px">Aksi</th></tr></thead>
            <tbody>
            @forelse($folders as $folder)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $folder->nama }}</td>
                    <td class="text-center"><span class="badge badge-info">{{ $folder->archives_count }}</span></td>
                    <td>
                        <a href="{{ route('admin.folders.edit', $folder) }}" class="btn btn-warning btn-xs"><i class="fas fa-edit"></i></a>
                        <form action="{{ route('admin.folders.destroy', $folder) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Hapus folder ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-xs"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada folder.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
