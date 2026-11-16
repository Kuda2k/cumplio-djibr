<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $systemDisplayName ?? $systemName }} | CUMPLIÓ</title>

    <link rel="stylesheet" href="{{ asset('dji/menu-web-adm/menu-compliance-dashboard.css') }}?v={{ file_exists(public_path('dji/menu-web-adm/menu-compliance-dashboard.css')) ? filemtime(public_path('dji/menu-web-adm/menu-compliance-dashboard.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('dji/shared/compliance-admin-standard.css') }}?v={{ file_exists(public_path('dji/shared/compliance-admin-standard.css')) ? filemtime(public_path('dji/shared/compliance-admin-standard.css')) : time() }}">
    <link rel="stylesheet" href="{{ asset('dji/shared/dji-admin-layout-csp.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('dji/shared/dji-admin-alineacion-core.css') }}?v={{ file_exists(public_path('dji/shared/dji-admin-alineacion-core.css')) ? filemtime(public_path('dji/shared/dji-admin-alineacion-core.css')) : time() }}">
    @stack('styles')
</head>
<body>
    <div class="cmp-shell">
        <header class="cmp-topbar">
            <div class="cmp-topbar__brand">
                <img class="cmp-topbar__logo" src="{{ asset('dji/branding/icono-core.png') }}" width="48" height="48" alt="Emblema institucional de CUMPLIÓ CORE">
                <div>
                    <div class="cmp-topbar__title">{{ $systemDisplayName ?? $systemName }}</div>
                    <div class="cmp-topbar__subtitle">{{ $systemSubtitle ?? 'Gestión, seguimiento y monitoreo' }}</div>
                </div>
            </div>
            <div class="cmp-topbar__right">
                <div class="cmp-topbar__version">| Versión {{ $systemVersion ?? '1.0.0' }}</div>
            </div>
        </header>

        <main class="cmp-main">
            @yield('content')
        </main>
    </div>

    <script src="{{ asset('dji/menu-web-adm/menu-compliance-dashboard.js') }}?v={{ file_exists(public_path('dji/menu-web-adm/menu-compliance-dashboard.js')) ? filemtime(public_path('dji/menu-web-adm/menu-compliance-dashboard.js')) : time() }}" defer></script>
    <script src="{{ asset('dji/shared/dji-admin-navigation-csp.js') }}?v=1" defer></script>
    @stack('scripts')
</body>
</html>