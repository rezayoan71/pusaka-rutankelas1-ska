@extends('layouts.admin')

@section('title', 'Daftar Pegawai')

@section('content')
<div class="card">
    <div class="card-header">
        <form method="GET" action="{{ route('employees.index') }}" class="form-inline">
            <input type="text" name="q" value="{{ request('q') }}" class="form-control mr-2 mb-1" placeholder="Cari nama / NIP">

            @if(auth()->user()->isSuperadmin())
                <select name="division" class="form-control mr-2 mb-1">
                    <option value="">Semua divisi</option>
                    @foreach($divisions as $divisi)
                        <option value="{{ $divisi->id }}" @selected(request('division') == $divisi->id)>{{ $divisi->nama }}</option>
                    @endforeach
                </select>
            @endif

            <select name="status" class="form-control mr-2 mb-1">
                <option value="">Semua pegawai</option>
                <option value="kosong" @selected(request('status') === 'kosong')>Belum punya arsip</option>
            </select>

            <button class="btn btn-primary mr-2 mb-1"><i class="fas fa-search"></i> Cari</button>
            @if(request()->hasAny(['q', 'division', 'status']))
                <a href="{{ route('employees.index') }}" class="btn btn-default mb-1">Reset</a>
            @endif
        </form>

        <div class="card-tools">
            <a href="{{ route('employees.create') }}" class="btn btn-success btn-sm">
                <i class="fas fa-plus"></i> Tambah Pegawai
            </a>
        </div>
    </div>

    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap">
            <thead>
            <tr>
                <th style="width:50px">No</th>
                <th>Nama</th>
                <th>NIP</th>
                @if(auth()->user()->isSuperadmin())<th>Divisi</th>@endif
                <th class="text-center">Arsip</th>
                <th style="width:200px">Aksi</th>
            </tr>
            </thead>
            <tbody>
            @forelse($employees as $pegawai)
                <tr>
                    <td>{{ $employees->firstItem() + $loop->index }}</td>
                    <td><a href="{{ route('employees.show', $pegawai) }}">{{ $pegawai->nama }}</a></td>
                    <td class="text-muted">{{ $pegawai->nip_format }}</td>
                    @if(auth()->user()->isSuperadmin())<td>{{ $pegawai->division->nama }}</td>@endif
                    <td class="text-center">
                        @if($pegawai->archives_count > 0)
                            <span class="badge badge-success">{{ $pegawai->archives_count }}</span>
                        @else
                            <span class="badge badge-secondary">Kosong</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('archives.create', ['employee' => $pegawai->id]) }}" class="btn btn-primary btn-xs" title="Tambah arsip"><i class="fas fa-file-upload"></i></a>
                        <a href="{{ route('employees.show', $pegawai) }}" class="btn btn-info btn-xs" title="Detail"><i class="fas fa-eye"></i></a>
                        @can('update', $pegawai)
                            <a href="{{ route('employees.edit', $pegawai) }}" class="btn btn-warning btn-xs" title="Edit"><i class="fas fa-edit"></i></a>
                        @endcan
                        @can('delete', $pegawai)
                            <form action="{{ route('employees.destroy', $pegawai) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Hapus pegawai ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-xs" title="Hapus"><i class="fas fa-trash"></i></button>
                            </form>
                        @endcan
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ auth()->user()->isSuperadmin() ? 6 : 5 }}" class="text-center text-muted py-4">
                        Belum ada pegawai.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($employees->hasPages())
        <div class="card-footer">{{ $employees->links('pagination::bootstrap-4') }}</div>
    @endif
</div>
@endsection
