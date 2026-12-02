<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | {{ config('instansi.aplikasi') }} {{ config('instansi.nama') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">

    @include('layouts.partials.styles')
</head>
<body class="login-modern">
    
<div class="login-shell">

    <div class="login-brand">
        <img src="{{ asset('images/logo.png') }}" alt="Logo {{ config('instansi.kementerian') }}">
        <span class="kem">{{ config('instansi.kementerian') }}</span>
        {{-- <h1>{{ config('instansi.aplikasi') }}<br>{{ config('instansi.nama') }}</h1> --}}
        <h1>{{ config('instansi.nama') }}</h1>
        <h5>{{ config('instansi.aplikasi') }}</h5>
        
        <p>Penyimpanan arsip berkas PDF yang tertata per divisi, aman, dan mudah dicari.</p>
    </div>

    <div class="login-form-wrap">
        <h2>Selamat datang</h2>
        <div class="sub">Masuk dengan akun divisi Anda untuk melanjutkan.</div>

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf

            <div class="form-group">
                <label for="email">Email</label>
                <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-envelope"></i></span></div>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="form-control @error('email') is-invalid @enderror" placeholder="nama@instansi.go.id">
                </div>
                @error('email')
                    <div class="text-danger mt-2" style="font-size:.82rem"><i class="fas fa-exclamation-circle"></i> {{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-lock"></i></span></div>
                    <input id="password" type="password" name="password" required
                           class="form-control @error('password') is-invalid @enderror" placeholder="Masukkan password">
                    <div class="input-group-append">
                        <span class="input-group-text" id="toggle-password" role="button" title="Tampilkan password" style="cursor:pointer">
                            <i class="fas fa-eye"></i>
                        </span>
                    </div>
                </div>
                @error('password')
                    <div class="text-danger mt-2" style="font-size:.82rem">{{ $message }}</div>
                @enderror
            </div>

            <div class="custom-control custom-checkbox mb-4">
                <input type="checkbox" class="custom-control-input" id="remember" name="remember">
                <label class="custom-control-label font-weight-normal" for="remember">Ingat saya</label>
            </div>

            <button type="submit" class="btn btn-login btn-block">
                Masuk <i class="fas fa-arrow-right ml-1"></i>
            </button>
        </form>

        <div class="login-foot">
            &copy; {{ date('Y') }} {{ config('instansi.nama') }} &middot; {{ config('instansi.negara') }}
        </div>
    </div>
</div>


<script>
    document.getElementById('toggle-password').addEventListener('click', function () {
        const input = document.getElementById('password');
        const icon = this.querySelector('i');
        const tampil = input.type === 'password';
        input.type = tampil ? 'text' : 'password';
        icon.className = tampil ? 'fas fa-eye-slash' : 'fas fa-eye';
    });
</script>
</body>
</html>
