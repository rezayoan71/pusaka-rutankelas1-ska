@extends('layouts.admin')

@section('title', 'Dashboard')
@section('wrapper-class', 'bg-batik')

@section('content')
@php($user = auth()->user())

<div class="hero">
    <small class="tag">{{ config('instansi.kementerian') }}</small>
    <h2>Halo, {{ $user->name }}</h2>
    <p>
        {{ now()->locale('id')->translatedFormat('l, d F Y') }}.
        @if($user->isSuperadmin())
            Anda masuk sebagai superadmin dan dapat mengelola seluruh arsip {{ config('instansi.nama') }}.
        @else
            Anda dapat menambah, melihat, dan mengunduh arsip divisi <strong>{{ $user->division?->nama }}</strong>.
        @endif
    </p>
    <a href="{{ route('archives.create') }}" class="btn btn-gold mr-2"><i class="fas fa-plus mr-1"></i> Tambah Arsip</a>
    <a href="{{ route('archives.index') }}" class="btn btn-ghost"><i class="fas fa-folder-open mr-1"></i> Lihat Arsip</a>
</div>

<div class="row">
    <div class="col-xl col-lg-4 col-sm-6">
        <div class="stat-card">
            <div class="icon-wrap ic-blue"><i class="fas fa-file-pdf"></i></div>
            <div>
                <div class="num">{{ $totalArsip }}</div>
                <div class="lbl">{{ $user->isSuperadmin() ? 'Total arsip' : 'Arsip divisi Anda' }}</div>
            </div>
        </div>
    </div>
    <div class="col-xl col-lg-4 col-sm-6">
        <div class="stat-card">
            <div class="icon-wrap ic-green"><i class="fas fa-id-card"></i></div>
            <div>
                <div class="num">{{ $totalPegawai }}</div>
                <div class="lbl">Pegawai</div>
            </div>
        </div>
    </div>
    <div class="col-xl col-lg-4 col-sm-6">
        <div class="stat-card">
            <div class="icon-wrap ic-gold"><i class="fas fa-folder"></i></div>
            <div>
                <div class="num">{{ $totalFolder }}</div>
                <div class="lbl">Folder</div>
            </div>
        </div>
    </div>
    @if($user->isSuperadmin())
        <div class="col-xl col-lg-4 col-sm-6">
            <div class="stat-card">
                <div class="icon-wrap ic-green"><i class="fas fa-sitemap"></i></div>
                <div>
                    <div class="num">{{ $totalDivisi }}</div>
                    <div class="lbl">Divisi</div>
                </div>
            </div>
        </div>
        <div class="col-xl col-lg-4 col-sm-6">
            <div class="stat-card">
                <div class="icon-wrap ic-blue"><i class="fas fa-users"></i></div>
                <div>
                    <div class="num">{{ $totalUser }}</div>
                    <div class="lbl">Akun pengguna</div>
                </div>
            </div>
        </div>
    @endif
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-trophy text-warning mr-1"></i> Pegawai dengan Arsip Terbanyak</h3>
            </div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <tbody>
                    @forelse($pegawaiTerbanyak as $pegawai)
                        <tr>
                            <td style="width:52px"><span class="rank rank-{{ $loop->iteration }}">{{ $loop->iteration }}</span></td>
                            <td>
                                <a href="{{ route('employees.show', $pegawai) }}"><strong>{{ $pegawai->nama }}</strong></a>
                                <small class="text-muted d-block">
                                    {{ $pegawai->nip_format }}@if($user->isSuperadmin()) &middot; {{ $pegawai->division->nama }}@endif
                                </small>
                            </td>
                            <td class="text-right"><span class="badge badge-success">{{ $pegawai->archives_count }} arsip</span></td>
                        </tr>
                    @empty
                        <tr><td class="text-center text-muted py-4">Belum ada pegawai yang memiliki arsip.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-folder-minus text-danger mr-1"></i> Pegawai Belum Memiliki Arsip</h3>
                <div class="card-tools"><span class="badge badge-danger">{{ $jumlahKosong }}</span></div>
            </div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <tbody>
                    @forelse($pegawaiKosong as $pegawai)
                        <tr>
                            <td>
                                <a href="{{ route('employees.show', $pegawai) }}"><strong>{{ $pegawai->nama }}</strong></a>
                                <small class="text-muted d-block">
                                    {{ $pegawai->nip_format }}@if($user->isSuperadmin()) &middot; {{ $pegawai->division->nama }}@endif
                                </small>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('archives.create', ['employee' => $pegawai->id]) }}" class="btn btn-primary btn-xs">
                                    <i class="fas fa-file-upload"></i> Tambah arsip
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="text-center text-muted py-4">Semua pegawai sudah memiliki arsip.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($jumlahKosong > $pegawaiKosong->count())
                <div class="card-footer text-center">
                    <a href="{{ route('employees.index', ['status' => 'kosong']) }}">Lihat semua ({{ $jumlahKosong }})</a>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Arsip Terbaru</h3>
        <div class="card-tools">
            <a href="{{ route('archives.index') }}" class="btn btn-default btn-sm">Lihat semua</a>
        </div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap mb-0">
            <thead>
            <tr>
                <th>Nama Pegawai</th><th>Dokumen</th><th>Folder</th>
                @if($user->isSuperadmin())<th>Divisi</th>@endif
                <th class="text-center">File</th><th>Tanggal</th>
            </tr>
            </thead>
            <tbody>
            @forelse($terbaru as $arsip)
                <tr>
                    <td><a href="{{ route('archives.show', $arsip) }}">{{ $arsip->nama_pegawai }}</a></td>
                    <td>{{ $arsip->nama_dokumen }}</td>
                    <td><span class="badge badge-secondary">{{ $arsip->folder->nama }}</span></td>
                    @if($user->isSuperadmin())<td>{{ $arsip->division->nama }}</td>@endif
                    <td class="text-center"><span class="badge badge-info">{{ $arsip->files_count }}</span></td>
                    <td class="text-muted">{{ $arsip->created_at->format('d/m/Y') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $user->isSuperadmin() ? 6 : 5 }}" class="text-center text-muted py-4">
                        Belum ada arsip. Klik <strong>Tambah Arsip</strong> untuk mulai.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
