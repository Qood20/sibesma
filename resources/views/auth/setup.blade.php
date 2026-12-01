<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar Admin · SIBESMA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="login-page">
    <main class="login-card">
        <a class="brand login-brand" href="{{ route('setup') }}">
            <span class="brand-mark">S</span>
            <span><strong>SIBESMA</strong><small>School bell system</small></span>
        </a>
        <p class="eyebrow">LANGKAH PERTAMA</p>
        <h1>Daftarkan Admin</h1>
        <p class="muted">Buat akun Admin pertama untuk masuk dan mulai mengatur bel sekolah. Pendaftaran ini hanya tersedia sekali.</p>

        @if($errors->any())
            <div class="notice notice-error" role="alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form class="stack-form" method="POST" action="{{ route('setup.store') }}">
            @csrf
            <label for="name">Nama Admin</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required autofocus>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>
            <label for="password_confirmation">Ulangi password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            <button class="button button-primary button-wide" type="submit">Buat akun Admin <span>→</span></button>
        </form>
        <p class="login-footnote">Setelah membuat akun, masuk menggunakan email dan password yang baru dibuat.</p>
    </main>
</body>
</html>
