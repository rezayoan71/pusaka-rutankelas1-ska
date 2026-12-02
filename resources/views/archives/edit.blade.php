@extends('layouts.admin')

@section('title', 'Edit Arsip')

@section('content')
<form method="POST" action="{{ route('archives.update', $archive) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('archives._form')
</form>
@endsection
