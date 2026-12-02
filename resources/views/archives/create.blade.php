@extends('layouts.admin')

@section('title', 'Tambah Arsip')

@section('content')
<form method="POST" action="{{ route('archives.store') }}" enctype="multipart/form-data">
    @csrf
    @include('archives._form')
</form>
@endsection
