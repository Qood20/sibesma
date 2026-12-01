<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · SIBESMA</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark">S</span>
                <span><strong>SIBESMA</strong><small>School bell system</small></span>
            </a>

            <div class="sidebar-label">MENU UTAMA</div>
            <nav class="main-nav" aria-label="Menu utama">
                <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <span class="nav-icon">⌂</span> Dashboard
                </a>
                <a class="{{ request()->routeIs('schedules.*') ? 'active' : '' }}" href="{{ route('schedules.index') }}">
                    <span class="nav-icon">◷</span> Jadwal Bel
                </a>
                <a class="{{ request()->routeIs('dashboard') ? 'active-manual' : '' }} manual-link" href="{{ route('dashboard') }}#bel-manual">
                    <span class="nav-icon">♫</span> Bel Manual
                </a>
                @if(auth()->user()->isAdmin())
                    <div class="sidebar-label settings-label">ADMINISTRASI</div>
                    <a class="{{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}">
                        <span class="nav-icon">⚙</span> Pengaturan
                    </a>
                @endif
            </nav>

            <div class="sidebar-footer">
                <span class="connection-dot"></span>
                <span><strong>Server aktif</strong><small>Panel kontrol SIBESMA</small></span>
            </div>
        </aside>

        <main class="main-area">
            <header class="topbar">
                <div class="breadcrumb">SIBESMA <span>/</span> @yield('section', 'Dashboard')</div>
                <div class="user-menu">
                    <div class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                    <div class="user-copy">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->isAdmin() ? 'Administrator' : 'Operator' }}</small>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="button button-quiet button-small" type="submit">Keluar</button>
                    </form>
                </div>
            </header>

            <div class="page-content">
                @if(session('success'))
                    <div class="notice notice-success" role="status">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="notice notice-error" role="alert">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="notice notice-error" role="alert">
                        <strong>Periksa kembali data yang dimasukkan.</strong>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
