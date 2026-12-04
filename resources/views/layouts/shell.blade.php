<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('dji.titulo', 'Declaración Jurada de Intereses') }} | CUMPLIÓ</title>
    {{-- Se conservan los assets existentes: gráficos, formularios y funcionalidad DJI. --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('dji/portal-estandar/dji-portal.css') }}?v=1.0.0">
    <link rel="stylesheet" href="{{ asset('dji/portal-estandar/dji-gia-dos-segmentos.css') }}?v=f15-r13-20261203">
    <script src="{{ asset('dji/portal-estandar/dji-gia-dos-segmentos.js') }}?v=1.0.5" defer></script>
    <script src="{{ asset('dji/portal-estandar/dji-portal.js') }}?v=1.0.0" defer></script>
    @stack('cabecera')
</head>
@php
    /* Contexto exclusivo de sesión SSO firmada de CORE: nunca del query string. */
    $djiCtx = \App\Dji\Core\ContextoSesion::ctx();
    $djiEntidad = trim((string) ($djiCtx['entidad_nombre'] ?? ''));
    if ($djiEntidad === '' && isset($panel)) {
        $djiEntidad = trim((string) ($panel->entidad->nombre ?? ''));
    }
    $djiEntidad = $djiEntidad !== '' ? $djiEntidad : 'Entidad institucional';
    $djiUsuario = trim((string) ($djiCtx['operador'] ?? $djiCtx['usuario_nombre'] ?? ''));
    $djiUsuario = $djiUsuario !== '' ? $djiUsuario : 'Usuario autorizado';
    $djiRol = trim((string) ($djiCtx['rol_nombre'] ?? $djiCtx['perfil_nombre'] ?? $djiCtx['perfil_codigo'] ?? ''));
    $djiRol = $djiRol !== '' ? $djiRol : 'Web Usuario';
    $djiModelo = trim((string) ($djiCtx['modelo_operativo_nombre'] ?? ''));
    $djiModelo = $djiModelo !== '' ? $djiModelo : 'Modelo operativo';
    $djiVersion = trim((string) ($djiCtx['version_sistema'] ?? config('dji.version', '1.0.0')));
    $djiVersion = $djiVersion !== '' ? $djiVersion : '1.0.0';
    $djiEsPanel = request()->routeIs('panel');
    $djiEmbebido = session('dji.embedded', false) === true;
    $djiCoreUrl = (string) config('dji.core.portal_url', '');
    /* El destino de desarrollo proviene del dominio CORE local, nunca del navegador. */
    if (app()->environment('local')) {
        $djiCoreUrl = 'https://core.test/entidad';
    }
    $djiCoreUrl = filter_var($djiCoreUrl, FILTER_VALIDATE_URL) && str_starts_with($djiCoreUrl, 'https://')
        ? $djiCoreUrl : null;
    // Solo el origen HTTPS del CORE institucional; no procede de referrer ni de la solicitud.
    $djiCoreOrigin = $djiCoreUrl ? parse_url($djiCoreUrl, PHP_URL_SCHEME).'://'.parse_url($djiCoreUrl, PHP_URL_HOST) : null;
@endphp
@if($djiEmbebido)
<body class="dji-embed-body" data-dji-gia-embed="1">
    <main id="dji-contenido" aria-label="Área funcional de Declaraciones Juradas de Intereses">
        @if(!$djiEsPanel && (request()->routeIs('data') || request()->routeIs('data.oyuo') || request()->routeIs('dashboard')))
            @php
                $djiPanelService = app(\App\Dji\Panel\PanelService::class);
                $djiEntidadActiva = \App\Dji\Core\CurrentEntidad::id();
                [$djiAnioInstitucional, $djiMesInstitucional] = $djiPanelService->seleccion(
                    $djiEntidadActiva,
                    filter_var(request()->query('anio'), FILTER_VALIDATE_INT) ?: null,
                    null
                );
                $djiPanelInstitucional = $djiPanelService->build($djiEntidadActiva, $djiAnioInstitucional, $djiMesInstitucional);
            @endphp
            <div class="dji-gia dji-gia--modulo" data-dji-gia-root data-dji-core-origin="{{ $djiCoreOrigin }}" data-testid="dji-dos-segmentos">
                @include('panel.partials.institucion', ['panel' => $djiPanelInstitucional])
                <section class="dji-gia__funcional dji-gia__funcional--contenido" aria-label="Área dinámica DJI">
                    @yield('contenido')
                </section>
            </div>
        @else
            @yield('contenido')
        @endif
    </main>
</body>
@else
<body class="dji-body dji-portal" data-dji-portal data-dji-mode="{{ $djiEsPanel ? 'panel' : 'full' }}" data-dji-embed="{{ $djiEmbebido ? 'entidad' : 'standalone' }}">
    <div class="dji-portal__shell">
        <header class="dji-portal__topbar" aria-label="Encabezado institucional Web Usuario">
            <div class="dji-portal__brand">
                <span class="dji-portal__shield" aria-hidden="true">
                    <svg viewBox="0 0 40 46" width="33" height="37" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M20 2L36 8V23C36 33 28 40 20 44C12 40 4 33 4 23V8L20 2Z" stroke="currentColor" stroke-width="1.7"/>
                        <path d="M20 6V40M7 18H33M11 11L29 34M29 11L11 34" stroke="currentColor" stroke-width="1.3" opacity=".65"/>
                    </svg>
                </span>
                <span class="dji-portal__brand-label">
                    <span class="dji-portal__brand-super">CUMPLIÓ · WEB USUARIO</span>
                    <strong>Declaración Jurada de Intereses</strong>
                    <small>Gestión y monitoreo institucional · DJI</small>
                </span>
            </div>
            <div class="dji-portal__top-right">
                <div class="dji-portal__institution">
                    <img src="{{ route('logo', [], false) }}" alt="Escudo de {{ $djiEntidad }}" width="46" height="46" loading="eager">
                    <div class="dji-portal__institution-text">
                        <span>ENTIDAD ACTIVA</span><strong>{{ $djiEntidad }}</strong>
                    </div>
                </div>
                <div class="dji-portal__identity">
                    <span class="dji-portal__avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($djiUsuario, 0, 1)) }}</span>
                    <span class="dji-portal__identity-text"><strong>{{ $djiUsuario }}</strong><small>{{ $djiRol }}</small></span>
                </div>
                <form method="POST" action="{{ route('salir', [], false) }}" class="dji-portal__logout">
                    @csrf
                    <button type="submit" aria-label="Cerrar sesión DJI" title="Cerrar sesión DJI">
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 2v10M5.5 5.5a9 9 0 1 0 13 0"/></svg>
                    </button>
                </form>
            </div>
        </header>
        <aside class="dji-portal__sidebar" aria-label="Menú Web Usuario DJI">
            <div class="dji-portal__sidebar-heading">DJI</div>
            <nav class="dji-portal__nav" aria-label="Navegación funcional">
                <a href="{{ route('panel', [], false) }}" @class(['is-active' => request()->routeIs('panel')]) @if(request()->routeIs('panel')) aria-current="page" @endif><span aria-hidden="true">⌂</span><span>Inicio</span></a>
                <a href="{{ route('data', [], false) }}" @class(['is-active' => request()->routeIs('data') || request()->routeIs('data.oyuo')]) @if(request()->routeIs('data') || request()->routeIs('data.oyuo')) aria-current="page" @endif><span aria-hidden="true">▤</span><span>Data</span></a>
                <a href="{{ route('dashboard', [], false) }}" @class(['is-active' => request()->routeIs('dashboard')]) @if(request()->routeIs('dashboard')) aria-current="page" @endif><span aria-hidden="true">▥</span><span>Indicadores</span></a>
                <a href="{{ route('panel', [], false) }}#bloques" title="Reportes por período"><span aria-hidden="true">▣</span><span>Reportes</span></a>
            </nav>
            <div class="dji-portal__sidebar-bottom">
                @if($djiCoreUrl)
                    <a href="{{ $djiCoreUrl }}" class="dji-portal__core-link" rel="noopener"><span aria-hidden="true">↩</span><span>Plataforma CORE</span></a>
                @endif
                <small>DJI · Versión {{ $djiVersion }}</small>
            </div>
        </aside>
        <main class="dji-portal__main" id="dji-contenido" aria-label="Área de trabajo DJI">
            <section class="dji-portal__context" aria-label="Contexto vigente de operación">
                <div>
                    <p class="dji-portal__eyebrow">SISTEMA / WEB USUARIO</p>
                    <h1>{{ $djiEsPanel ? 'Panel de seguimiento de DJI' : ((request()->routeIs('data') || request()->routeIs('data.oyuo')) ? 'Gestión de Data' : 'Indicadores y reportes DJI') }}</h1>
                    <p>{{ $djiEntidad }}</p>
                </div>
                <div class="dji-portal__context-right">
                    <span class="dji-portal__model">{{ $djiModelo }}</span>
                    <span class="dji-portal__version">Versión {{ $djiVersion }}</span>
                </div>
            </section>
            <section class="dji-portal__workspace" aria-label="Contenido funcional DJI">
                {{-- El panel conserva íntegra su matriz y rutas originales; solo se recorta la cabecera legada. --}}
                <div class="dji-portal__viewport" id="dji-portal-viewport" data-testid="dji-portal-viewport">
                    <div class="dji-stage" id="dji-stage" data-testid="dji-stage">
                        @yield('contenido')
                    </div>
                </div>
            </section>
        </main>
    </div>
</body>
@endif
</html>
