<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tiket OPD')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@auth
    @php($currentUser = auth()->user())
    <div class="workspace-shell">
        <aside class="workspace-sidebar" aria-label="Navigasi utama">
            <a class="brand workspace-brand" href="{{ $currentUser->isOperator() ? route('operator.dashboard') : route('opd.tickets.index') }}">
                <span class="brand-wordmark">TIKET PENGADUAN</span>
            </a>

            <div class="sidebar-label">Menu Utama</div>
            <nav class="workspace-nav">
                @if ($currentUser->isOperator())
                    <a @class(['workspace-nav-link', 'is-active' => request()->routeIs('operator.dashboard')])
                       href="{{ route('operator.dashboard') }}">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <rect x="3.5" y="3.5" width="7" height="7" rx="1.5"></rect>
                            <rect x="13.5" y="3.5" width="7" height="7" rx="1.5"></rect>
                            <rect x="3.5" y="13.5" width="7" height="7" rx="1.5"></rect>
                            <rect x="13.5" y="13.5" width="7" height="7" rx="1.5"></rect>
                        </svg>
                        <span>Dashboard</span>
                    </a>
                @endif

                <a @class(['workspace-nav-link', 'is-active' => request()->routeIs('operator.tickets.*', 'opd.tickets.*')])
                   href="{{ $currentUser->isOperator() ? route('operator.tickets.index') : route('opd.tickets.index') }}">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M5 4.5h14a1.5 1.5 0 0 1 1.5 1.5v3a3 3 0 0 0 0 6v3a1.5 1.5 0 0 1-1.5 1.5H5A1.5 1.5 0 0 1 3.5 18v-3a3 3 0 0 0 0-6v-3A1.5 1.5 0 0 1 5 4.5Z"></path>
                        <path d="M9 8h6M9 12h6M9 16h3"></path>
                    </svg>
                    <span>Daftar Tiket</span>
                </a>

                @if ($currentUser->isOperator())
                    <a class="workspace-nav-link" href="{{ route('operator.dashboard') }}#opd-recap">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M4 19.5h16M6.5 16V10m5 6V5m5 11v-4"></path>
                            <path d="M4.5 7.5 9 4l4 4 6.5-5"></path>
                        </svg>
                        <span>Rekap OPD</span>
                    </a>
                @endif
            </nav>

            <div class="sidebar-promo">
                <span class="sidebar-promo-mark" aria-hidden="true">T</span>
                <strong>Pantau layanan lebih mudah</strong>
                <p>Kelola pengaduan dan ikuti progres tiket dari satu tempat.</p>
                <a href="{{ $currentUser->isOperator() ? route('operator.tickets.create') : route('opd.tickets.create') }}">
                    Buat tiket
                    <span aria-hidden="true">&rarr;</span>
                </a>
            </div>

            <div class="sidebar-user">
                <span class="sidebar-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($currentUser->name, 0, 1)) }}</span>
                <span class="sidebar-user-copy">
                    <strong>{{ $currentUser->name }}</strong>
                    <small>{{ $currentUser->isOperator() ? 'Operator' : 'Administrator OPD' }}</small>
                </span>
            </div>
        </aside>

        <div class="workspace-main">
            <header class="topbar">
                <div class="topbar-context">
                    <span>Ruang Kerja</span>
                    <strong>@yield('workspace-heading', 'Tiket OPD')</strong>
                </div>
                <div class="topbar-actions">
                    <span class="topbar-date">{{ now()->format('d M Y') }}</span>
                    <span class="topbar-divider" aria-hidden="true"></span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="logout-button" type="submit">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M10 4H5.5A1.5 1.5 0 0 0 4 5.5v13A1.5 1.5 0 0 0 5.5 20H10"></path>
                                <path d="M14 16l4-4-4-4m4 4H9"></path>
                            </svg>
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <main class="page-shell">
@else
    <header class="site-header">
        <div class="header-inner">
            <a class="brand" href="{{ route('login') }}">
                <span class="brand-wordmark">TIKET PENGADUAN</span>
            </a>
        </div>
    </header>

    <main class="page-shell">
@endauth
        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                <p>Periksa kembali isian Anda.</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
@auth
    </div>
</div>
@endauth
</body>
</html>
