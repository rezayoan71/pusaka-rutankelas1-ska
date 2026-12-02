@extends('layouts.admin')

@php($edit = isset($employee) && $employee)
@section('title', $edit ? 'Edit Pegawai' : 'Tambah Pegawai')

@section('content')
<div class="card" style="max-width:640px">
    <form method="POST" action="{{ $edit ? route('employees.update', $employee) : route('employees.store') }}">
        @csrf
        @if($edit) @method('PUT') @endif

        <div class="card-body">
            @if(auth()->user()->isSuperadmin() && ! $edit)
                <div class="form-group">
                    <label>Divisi <span class="text-danger">*</span></label>
                    <select name="division_id" class="form-control @error('division_id') is-invalid @enderror" required>
                        <option value="">-- Pilih divisi --</option>
                        @foreach($divisions as $divisi)
                            <option value="{{ $divisi->id }}" @selected(old('division_id') == $divisi->id)>{{ $divisi->nama }}</option>
                        @endforeach
                    </select>
                    @error('division_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
            @elseif($edit)
                <div class="form-group">
                    <label>Divisi</label>
                    <input type="text" class="form-control" value="{{ $employee->division->nama }}" disabled>
                </div>
            @endif

            <div class="form-group">
                <label>Nama Pegawai <span class="text-danger">*</span></label>
                <input type="text" name="nama" maxlength="255" required autofocus
                       class="form-control @error('nama') is-invalid @enderror"
                       value="{{ old('nama', $employee->nama ?? '') }}">
                @error('nama')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>

            <div class="form-group mb-0">
                <label>NIP <span class="text-danger">*</span></label>
                <input type="text" name="nip" id="nip" inputmode="numeric" maxlength="24" required
                       class="form-control @error('nip') is-invalid @enderror"
                       placeholder="18 digit angka"
                       value="{{ old('nip', $employee->nip ?? '') }}">
                @error('nip')<span class="invalid-feedback">{{ $message }}</span>@enderror
                <small class="text-muted">
                    Spasi atau titik boleh ditulis, akan diabaikan.
                    <span id="nip-hitung" class="font-weight-bold ml-1"></span>
                </small>
            </div>
        </div>

        <div class="card-footer">
            <button class="btn btn-success"><i class="fas fa-save"></i> Simpan</button>
            <a href="{{ route('employees.index') }}" class="btn btn-default">Batal</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const input = document.getElementById('nip');
        const label = document.getElementById('nip-hitung');
        function hitung() {
            const n = input.value.replace(/\D/g, '').length;
            label.textContent = n + '/18 digit';
            label.className = 'font-weight-bold ml-1 ' + (n === 18 ? 'text-success' : 'text-muted');
        }
        input.addEventListener('input', hitung);
        hitung();
    })();
</script>
@endpush
