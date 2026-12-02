@extends('layouts.admin')

@php($edit = isset($folder) && $folder)
@section('title', $edit ? 'Edit Folder' : 'Tambah Folder')

@section('content')
<div class="card" style="max-width:600px">
    <form method="POST" action="{{ $edit ? route('admin.folders.update', $folder) : route('admin.folders.store') }}">
        @csrf
        @if($edit) @method('PUT') @endif
        <div class="card-body">
            <div class="form-group">
                <label>Nama Folder <span class="text-danger">*</span></label>
                <input type="text" name="nama" maxlength="100" required autofocus
                       class="form-control @error('nama') is-invalid @enderror"
                       value="{{ old('nama', $folder->nama ?? '') }}" placeholder="mis. Kepangkatan">
                @error('nama')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
        </div>
        <div class="card-footer">
            <button class="btn btn-success"><i class="fas fa-save"></i> Simpan</button>
            <a href="{{ route('admin.folders.index') }}" class="btn btn-default">Batal</a>
        </div>
    </form>
</div>
@endsection
