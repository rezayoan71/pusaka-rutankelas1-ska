@extends('layouts.admin')

@section('title', 'Log Aktivitas')

@php
    $warna = [
        'login' => 'info', 'logout' => 'secondary', 'login_gagal' => 'danger',
        'upload' => 'success', 'tambah' => 'success', 'aktifkan' => 'success',
        'edit' => 'warning', 'lihat' => 'primary', 'unduh' => 'primary',
        'hapus' => 'danger', 'nonaktifkan' => 'danger',
    ];
@endphp

@section('content')
<div class="card">
    <div class="card-header">
        <form method="GET" action="{{ route('admin.logs.index') }}">
            <div class="form-row">
                <div class="col-md-2 mb-2">
                    <label class="mb-0 text-sm">Dari tanggal</label>
                    <input type="date" name="dari" value="{{ request('dari') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mb-0 text-sm">Sampai tanggal</label>
                    <input type="date" name="sampai" value="{{ request('sampai') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mb-0 text-sm">Divisi</label>
                    <select name="division" class="form-control form-control-sm">
                        <option value="">Semua</option>
                        @foreach($divisions as $divisi)
                            <option value="{{ $divisi->id }}" @selected(request('division') == $divisi->id)>{{ $divisi->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mb-0 text-sm">User</label>
                    <select name="user" class="form-control form-control-sm">
                        <option value="">Semua</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" @selected(request('user') == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mb-0 text-sm">Aksi</label>
                    <select name="aksi" class="form-control form-control-sm">
                        <option value="">Semua</option>
                        @foreach($aksiList as $aksi)
                            <option value="{{ $aksi }}" @selected(request('aksi') === $aksi)>{{ $aksi }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mb-0 text-sm">Kata kunci</label>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Deskripsi">
                </div>
            </div>
            <button class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Terapkan</button>
            @if(request()->hasAny(['dari', 'sampai', 'division', 'user', 'aksi', 'q']))
                <a href="{{ route('admin.logs.index') }}" class="btn btn-default btn-sm">Reset</a>
            @endif
        </form>
    </div>

    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover">
            <thead>
            <tr><th style="width:150px">Waktu</th><th>User</th><th>Divisi</th><th>Aksi</th><th>Deskripsi</th><th>IP</th></tr>
            </thead>
            <tbody>
            @forelse($logs as $log)
                <tr>
                    <td class="text-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                    <td class="text-nowrap">{{ $log->user?->name ?? '-' }}</td>
                    <td class="text-nowrap">{{ $log->division?->nama ?? '-' }}</td>
                    <td><span class="badge badge-{{ $warna[$log->aksi] ?? 'light' }}">{{ $log->aksi }}</span></td>
                    <td>{{ $log->deskripsi }}</td>
                    <td class="text-nowrap text-muted">{{ $log->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada log yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
        <div class="card-footer">{{ $logs->links('pagination::bootstrap-4') }}</div>
    @endif
</div>
@endsection
