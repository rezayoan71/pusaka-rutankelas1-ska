<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ config('instansi.aplikasi') }} {{ config('instansi.nama') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">

    @include('layouts.partials.styles')
    @stack('styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper" >

    {{-- Navbar --}}
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
        </ul>

        <ul class="navbar-nav ml-auto align-items-center">
            <li class="nav-item mr-2">
                <div class="user-chip">
                    <div class="avatar">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
                    <div class="meta d-none d-sm-block">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->isSuperadmin() ? 'Superadmin' : auth()->user()->division?->nama }}</small>
                    </div>
                </div>
            </li>
            <li class="nav-item">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-logout">
                        <i class="fas fa-sign-out-alt"></i> <span class="d-none d-sm-inline">Keluar</span>
                    </button>
                </form>
            </li>
        </ul>
    </nav>

    {{-- Sidebar --}}
    <aside class="main-sidebar elevation-0">
        <a href="{{ route('dashboard') }}" class="brand-link">
            <img src="{{ asset('images/logo-128.png') }}" alt="Logo" class="brand-logo">
            <span class="brand-text">
                {{ config('instansi.nama') }}
                <small>{{ config('instansi.aplikasi') }}</small>
            </span>
        </a>

        <div class="sidebar">
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                    <li class="nav-header">MENU UTAMA</li>
                    <li class="nav-item">
                        <a href="{{ route('dashboard') }}"
                           class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-th-large"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('employees.index') }}"
                           class="nav-link {{ request()->routeIs('employees.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-id-card"></i>
                            <p>Pegawai</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('archives.index') }}"
                           class="nav-link {{ request()->routeIs('archives.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-folder-open"></i>
                            <p>Arsip</p>
                        </a>
                    </li>

                    @if(auth()->user()->isSuperadmin())
                        <li class="nav-header">ADMINISTRASI</li>
                        <li class="nav-item">
                            <a href="{{ route('admin.folders.index') }}"
                               class="nav-link {{ request()->routeIs('admin.folders.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-folder"></i><p>Folder</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('admin.divisions.index') }}"
                               class="nav-link {{ request()->routeIs('admin.divisions.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-sitemap"></i><p>Divisi</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('admin.users.index') }}"
                               class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-users"></i><p>Akun Pengguna</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('admin.logs.index') }}"
                               class="nav-link {{ request()->routeIs('admin.logs.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-history"></i><p>Log Aktivitas</p>
                            </a>
                        </li>
                    @endif
                </ul>
            </nav>

            <div class="sidebar-footer">
                {{ config('instansi.kementerian') }}
            </div>
        </div>
    </aside>

    {{-- Konten --}}
    <div class="content-wrapper @yield('wrapper-class', 'bg-batik')">
        <section class="content-header">
            <div class="container-fluid">
                <h1>@yield('title', 'Dashboard')</h1>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <i class="fas fa-exclamation-circle mr-1"></i> {{ session('error') }}
                    </div>
                @endif

                @yield('content')
            </div>
        </section>
    </div>

    <footer class="main-footer">
        <strong>{{ config('instansi.aplikasi') }} {{ config('instansi.nama') }}</strong>
        <span class="float-right d-none d-sm-inline">{{ config('instansi.kementerian') }}</span>
    </footer>
</div>

@include('layouts.partials.scripts')
@stack('scripts')
</body>
</html>
