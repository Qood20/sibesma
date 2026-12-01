<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk · SIBESMA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <main class="login-card">
        <a class="brand login-brand" href="{{ route('login') }}">
            <span class="brand-mark">S</span>
            <span><strong>SIBESMA</strong><small>School bell system</small></span>
        </a>
        <p class="eyebrow">SELAMAT DATANG KEMBALI</p>
        <h1>Masuk ke akun Anda</h1>
        <p class="muted">Masuk dengan akun Admin atau Operator untuk mengelola bel sekolah.</p>

        @if(session('success'))
            <div class="notice notice-success" role="status">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="notice notice-error" role="alert">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="notice notice-error" role="alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form class="stack-form" method="POST" action="{{ route('login.store') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <label class="checkbox-row remember-row">
                <input type="checkbox" name="remember" value="1">
                <span>Ingat saya</span>
            </label>
            <button class="button button-primary button-wide" type="submit">Masuk ke dashboard <span>→</span></button>
        </form>
        <p class="login-footnote">Belum pernah menyiapkan aplikasi? <a href="{{ route('setup') }}">Buat akun Admin pertama</a></p>
    </main>
</body>
</html>
