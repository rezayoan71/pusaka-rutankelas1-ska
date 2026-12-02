@extends('layouts.admin')

@section('title', 'Detail Pegawai')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">{{ $employee->nama }}</h3>
        <div class="card-tools">
            <a href="{{ route('archives.create', ['employee' => $employee->id]) }}" class="btn btn-primary btn-sm"><i class="fas fa-file-upload"></i> Tambah Arsip</a>
            @can('update', $employee)
                <a href="{{ route('employees.edit', $employee) }}" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</a>
            @endcan
            <a href="{{ route('employees.index') }}" class="btn btn-default btn-sm">Kembali</a>
        </div>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Nama</dt><dd class="col-sm-9">{{ $employee->nama }}</dd>
            <dt class="col-sm-3">NIP</dt><dd class="col-sm-9">{{ $employee->nip_format }}</dd>
            <dt class="col-sm-3">Divisi</dt><dd class="col-sm-9">{{ $employee->division->nama }}</dd>
            <dt class="col-sm-3">Jumlah arsip</dt><dd class="col-sm-9">{{ $archives->count() }}</dd>
        </dl>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">Arsip Pegawai</h3></div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap mb-0">
            <thead><tr><th style="width:50px">No</th><th>Dokumen</th><th>Folder</th><th class="text-center">File</th><th>Tanggal</th><th style="width:80px">Aksi</th></tr></thead>
            <tbody>
            @forelse($archives as $arsip)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $arsip->nama_dokumen }}</td>
                    <td><span class="badge badge-secondary">{{ $arsip->folder->nama }}</span></td>
                    <td class="text-center"><span class="badge badge-info">{{ $arsip->files_count }}</span></td>
                    <td class="text-muted">{{ $arsip->created_at->format('d/m/Y') }}</td>
                    <td><a href="{{ route('archives.show', $arsip) }}" class="btn btn-info btn-xs"><i class="fas fa-eye"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Pegawai ini belum memiliki arsip.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
