<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Vouchers · Flora')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="{{ route('campaigns.index') }}">
                <span class="brand-mark" aria-hidden="true">F</span>
                <span>
                    <span class="brand-name">Flora</span>
                    <span class="brand-caption">Vouchers & clientes</span>
                </span>
            </a>

            <div class="nav-label">Operación</div>
            <a class="nav-link {{ request()->routeIs('vouchers.reader') ? 'is-active' : '' }}" href="{{ route('vouchers.reader') }}">
                <span class="nav-glyph" aria-hidden="true">⌗</span>
                <span>Escanear QR</span>
            </a>
            <a class="nav-link {{ request()->routeIs('campaigns.index') ? 'is-active' : '' }}" href="{{ route('campaigns.index') }}">
                <span class="nav-glyph" aria-hidden="true">◷</span>
                <span>Campañas</span>
            </a>
            <a class="nav-link {{ request()->routeIs('campaigns.create') ? 'is-active' : '' }}" href="{{ route('campaigns.create') }}">
                <span class="nav-glyph" aria-hidden="true">＋</span>
                <span>Nuevo lote</span>
            </a>

            <div class="sidebar-footer">
                @if (auth()->check())
                    <div>
                        <div class="staff-name">{{ auth()->user()->name }}</div>
                        <div class="staff-role">Personal</div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="logout-button" type="submit">Salir</button>
                    </form>
                @else
                    <div>
                        <div class="staff-name">Modo local</div>
                        <div class="staff-role">Acceso del proyecto</div>
                    </div>
                @endif
            </div>
        </aside>

        <main class="workspace">
            <div class="topline">
                <span class="breadcrumb">Flora <span aria-hidden="true">/</span> @yield('breadcrumb')</span>
            </div>

            @if (session('status'))
                <div class="flash" role="status">{{ session('status') }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>