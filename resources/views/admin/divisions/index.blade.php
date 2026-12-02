@extends('layouts.admin')

@section('title', 'Divisi')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Daftar Divisi</h3>
        <div class="card-tools">
            <a href="{{ route('admin.divisions.create') }}" class="btn btn-success btn-sm"><i class="fas fa-plus"></i> Tambah Divisi</a>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover">
            <thead>
            <tr><th style="width:50px">No</th><th>Nama Divisi</th><th class="text-center">Akun</th><th class="text-center">Arsip</th><th style="width:120px">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse($divisions as $division)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $division->nama }}</td>
                    <td class="text-center"><span class="badge badge-primary">{{ $division->users_count }}</span></td>
                    <td class="text-center"><span class="badge badge-info">{{ $division->archives_count }}</span></td>
                    <td>
                        <a href="{{ route('admin.divisions.edit', $division) }}" class="btn btn-warning btn-xs"><i class="fas fa-edit"></i></a>
                        <form action="{{ route('admin.divisions.destroy', $division) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Hapus divisi ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-xs"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada divisi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
