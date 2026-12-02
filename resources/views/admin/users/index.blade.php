@extends('layouts.admin')

@section('title', 'Akun Pengguna')

@section('content')
<div class="card">
    <div class="card-header">
        <form method="GET" action="{{ route('admin.users.index') }}" class="form-inline">
            <input type="text" name="q" value="{{ request('q') }}" class="form-control mr-2 mb-1" placeholder="Cari nama / email">
            <select name="division" class="form-control mr-2 mb-1">
                <option value="">Semua divisi</option>
                @foreach($divisions as $divisi)
                    <option value="{{ $divisi->id }}" @selected(request('division') == $divisi->id)>{{ $divisi->nama }}</option>
                @endforeach
            </select>
            <select name="role" class="form-control mr-2 mb-1">
                <option value="">Semua role</option>
                <option value="superadmin" @selected(request('role') === 'superadmin')>Superadmin</option>
                <option value="user" @selected(request('role') === 'user')>User divisi</option>
            </select>
            <button class="btn btn-primary mr-2 mb-1"><i class="fas fa-search"></i> Cari</button>
            @if(request()->hasAny(['q', 'division', 'role']))
                <a href="{{ route('admin.users.index') }}" class="btn btn-default mb-1">Reset</a>
            @endif
        </form>
        <div class="card-tools">
            <a href="{{ route('admin.users.create') }}" class="btn btn-success btn-sm"><i class="fas fa-plus"></i> Tambah Akun</a>
        </div>
    </div>

    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap">
            <thead>
            <tr><th style="width:50px">No</th><th>Nama</th><th>Email</th><th>Divisi</th><th>Role</th><th>Status</th><th style="width:170px">Aksi</th></tr>
            </thead>
            <tbody>
            @forelse($users as $u)
                <tr>
                    <td>{{ $users->firstItem() + $loop->index }}</td>
                    <td>{{ $u->name }} @if($u->is(auth()->user()))<span class="badge badge-light">Anda</span>@endif</td>
                    <td>{{ $u->email }}</td>
                    <td>{{ $u->division?->nama ?? '-' }}</td>
                    <td>
                        @if($u->isSuperadmin())<span class="badge badge-danger">Superadmin</span>
                        @else<span class="badge badge-info">User</span>@endif
                    </td>
                    <td>
                        @if($u->is_active)<span class="badge badge-success">Aktif</span>
                        @else<span class="badge badge-secondary">Nonaktif</span>@endif
                    </td>
                    <td>
                        <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-warning btn-xs" title="Edit"><i class="fas fa-edit"></i></a>

                        @unless($u->is(auth()->user()))
                            <form action="{{ route('admin.users.toggle', $u) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun ini?')">
                                @csrf @method('PATCH')
                                <button class="btn btn-default btn-xs" title="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                    <i class="fas {{ $u->is_active ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                </button>
                            </form>
                            <form action="{{ route('admin.users.destroy', $u) }}" method="POST" class="d-inline"
                                  onsubmit="return confirm('Hapus akun ini secara permanen?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-xs" title="Hapus"><i class="fas fa-trash"></i></button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada akun.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
        <div class="card-footer">{{ $users->links('pagination::bootstrap-4') }}</div>
    @endif
</div>
@endsection
