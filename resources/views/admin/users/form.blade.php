@extends('layouts.admin')

@php($edit = isset($user) && $user)
@section('title', $edit ? 'Edit Akun' : 'Tambah Akun')

@section('content')
<div class="card" style="max-width:700px">
    <form method="POST" action="{{ $edit ? route('admin.users.update', $user) : route('admin.users.store') }}">
        @csrf
        @if($edit) @method('PUT') @endif

        <div class="card-body">
            <div class="form-group">
                <label>Nama <span class="text-danger">*</span></label>
                <input type="text" name="name" required maxlength="255"
                       class="form-control @error('name') is-invalid @enderror"
                       value="{{ old('name', $user->name ?? '') }}">
                @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>

            <div class="form-group">
                <label>Email <span class="text-danger">*</span></label>
                <input type="email" name="email" required maxlength="255"
                       class="form-control @error('email') is-invalid @enderror"
                       value="{{ old('email', $user->email ?? '') }}">
                @error('email')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>

            @php($roleSekarang = old('role', $user->role ?? 'user'))
            <div class="form-group">
                <label>Role <span class="text-danger">*</span></label>
                <select name="role" id="role" class="form-control @error('role') is-invalid @enderror">
                    <option value="user" @selected($roleSekarang === 'user')>User divisi</option>
                    <option value="superadmin" @selected($roleSekarang === 'superadmin')>Superadmin</option>
                </select>
                @error('role')<span class="invalid-feedback">{{ $message }}</span>@enderror
                @if($edit && $user->is(auth()->user()))
                    <small class="text-muted">Role dan status akun Anda sendiri tidak dapat diubah.</small>
                @endif
            </div>

            <div class="form-group" id="division-group">
                <label>Divisi <span class="text-danger">*</span></label>
                <select name="division_id" class="form-control @error('division_id') is-invalid @enderror">
                    <option value="">-- Pilih divisi --</option>
                    @foreach($divisions as $divisi)
                        <option value="{{ $divisi->id }}" @selected(old('division_id', $user->division_id ?? null) == $divisi->id)>{{ $divisi->nama }}</option>
                    @endforeach
                </select>
                @error('division_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>

            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Password @unless($edit)<span class="text-danger">*</span>@endunless</label>
                    <input type="password" name="password" autocomplete="new-password"
                           class="form-control @error('password') is-invalid @enderror" @unless($edit) required @endunless>
                    @error('password')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    @if($edit)<small class="text-muted">Kosongkan jika tidak diubah. Minimal 8 karakter.</small>@endif
                </div>
                <div class="col-md-6 form-group">
                    <label>Konfirmasi Password</label>
                    <input type="password" name="password_confirmation" autocomplete="new-password" class="form-control">
                </div>
            </div>

            <div class="form-group mb-0">
                <input type="hidden" name="is_active" value="0">
                <div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
                        @checked(old('is_active', $user->is_active ?? true))>
                    <label class="custom-control-label" for="is_active">Akun aktif</label>
                </div>
            </div>
        </div>

        <div class="card-footer">
            <button class="btn btn-success"><i class="fas fa-save"></i> Simpan</button>
            <a href="{{ route('admin.users.index') }}" class="btn btn-default">Batal</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const role = document.getElementById('role');
        const group = document.getElementById('division-group');
        function sync() { group.style.display = role.value === 'user' ? '' : 'none'; }
        role.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
