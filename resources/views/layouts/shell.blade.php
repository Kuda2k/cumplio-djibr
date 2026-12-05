<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('djibr.titulo', 'Declaración Jurada de Ingresos, Bienes y Rentas') }} | CUMPLIÓ</title>
    {{-- Se conservan los assets existentes: gráficos, formularios y funcionalidad DJIBR. --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('djibr/portal-estandar/djibr-portal.css') }}?v=1.0.0">
    <link rel="stylesheet" href="{{ asset('djibr/portal-estandar/djibr-gia-dos-segmentos.css') }}?v=f15-r13-20261203">
    <script src="{{ asset('djibr/portal-estandar/djibr-gia-dos-segmentos.js') }}?v=1.0.5" defer></script>
    <script src="{{ asset('djibr/portal-estandar/djibr-portal.js') }}?v=1.0.0" defer></script>
    @stack('cabecera')
</head>
@php
    /* Contexto exclusivo de sesión SSO firmada de CORE: nunca del query string. */
    $djibrCtx = \App\Djibr\Core\ContextoSesion::ctx();
    $djibrEntidad = trim((string) ($djibrCtx['entidad_nombre'] ?? ''));
    if ($djibrEntidad === '' && isset($panel)) {
        $djibrEntidad = trim((string) ($panel->entidad->nombre ?? ''));
    }
    $djibrEntidad = $djibrEntidad !== '' ? $djibrEntidad : 'Entidad institucional';
    $djibrUsuario = trim((string) ($djibrCtx['operador'] ?? $djibrCtx['usuario_nombre'] ?? ''));
    $djibrUsuario = $djibrUsuario !== '' ? $djibrUsuario : 'Usuario autorizado';
    $djibrRol = trim((string) ($djibrCtx['rol_nombre'] ?? $djibrCtx['perfil_nombre'] ?? $djibrCtx['perfil_codigo'] ?? ''));
    $djibrRol = $djibrRol !== '' ? $djibrRol : 'Web Usuario';
    $djibrModelo = trim((string) ($djibrCtx['modelo_operativo_nombre'] ?? ''));
    $djibrModelo = $djibrModelo !== '' ? $djibrModelo : 'Modelo operativo';
    $djibrVersion = trim((string) ($djibrCtx['version_sistema'] ?? config('djibr.version', '1.0.0')));
    $djibrVersion = $djibrVersion !== '' ? $djibrVersion : '1.0.0';
    $djibrEsPanel = request()->routeIs('panel');
    $djibrEmbebido = session('djibr.embedded', false) === true;
    $djibrCoreUrl = (string) config('djibr.core.portal_url', '');
    /* El destino de desarrollo proviene del dominio CORE local, nunca del navegador. */
    if (app()->environment('local')) {
        $djibrCoreUrl = 'https://core.test/entidad';
    }
    $djibrCoreUrl = filter_var($djibrCoreUrl, FILTER_VALIDATE_URL) && str_starts_with($djibrCoreUrl, 'https://')
        ? $djibrCoreUrl : null;
    // Solo el origen HTTPS del CORE institucional; no procede de referrer ni de la solicitud.
    $djibrCoreOrigin = $djibrCoreUrl ? parse_url($djibrCoreUrl, PHP_URL_SCHEME).'://'.parse_url($djibrCoreUrl, PHP_URL_HOST) : null;
@endphp
@if($djibrEmbebido)
<body class="djibr-embed-body" data-djibr-gia-embed="1">
    <main id="djibr-contenido" aria-label="Área funcional de Declaraciones Juradas de Ingresos, Bienes y Rentas">
        @if(!$djibrEsPanel && (request()->routeIs('data') || request()->routeIs('data.oyuo') || request()->routeIs('dashboard')))
            @php
                $djibrPanelService = app(\App\Djibr\Panel\PanelService::class);
                $djibrEntidadActiva = \App\Djibr\Core\CurrentEntidad::id();
                [$djibrAnioInstitucional, $djibrMesInstitucional] = $djibrPanelService->seleccion(
                    $djibrEntidadActiva,
                    filter_var(request()->query('anio'), FILTER_VALIDATE_INT) ?: null,
                    null
                );
                $djibrPanelInstitucional = $djibrPanelService->build($djibrEntidadActiva, $djibrAnioInstitucional, $djibrMesInstitucional);
            @endphp
            <div class="djibr-gia djibr-gia--modulo" data-djibr-gia-root data-djibr-core-origin="{{ $djibrCoreOrigin }}" data-testid="djibr-dos-segmentos">
                @include('panel.partials.institucion', ['panel' => $djibrPanelInstitucional])
                <section class="djibr-gia__funcional djibr-gia__funcional--contenido" aria-label="Área dinámica DJIBR">
                    @yield('contenido')
                </section>
            </div>
        @else
            @yield('contenido')
        @endif
    </main>
</body>
@else
<body class="djibr-body djibr-portal" data-djibr-portal data-djibr-mode="{{ $djibrEsPanel ? 'panel' : 'full' }}" data-djibr-embed="{{ $djibrEmbebido ? 'entidad' : 'standalone' }}">
    <div class="djibr-portal__shell">
        <header class="djibr-portal__topbar" aria-label="Encabezado institucional Web Usuario">
            <div class="djibr-portal__brand">
                <span class="djibr-portal__shield" aria-hidden="true">
                    <svg viewBox="0 0 40 46" width="33" height="37" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M20 2L36 8V23C36 33 28 40 20 44C12 40 4 33 4 23V8L20 2Z" stroke="currentColor" stroke-width="1.7"/>
                        <path d="M20 6V40M7 18H33M11 11L29 34M29 11L11 34" stroke="currentColor" stroke-width="1.3" opacity=".65"/>
                    </svg>
                </span>
                <span class="djibr-portal__brand-label">
                    <span class="djibr-portal__brand-super">CUMPLIÓ · WEB USUARIO</span>
                    <strong>Declaración Jurada de Ingresos, Bienes y Rentas</strong>
                    <small>Gestión y monitoreo institucional · DJIBR</small>
                </span>
            </div>
            <div class="djibr-portal__top-right">
                <div class="djibr-portal__institution">
                    <img src="{{ route('logo', [], false) }}" alt="Escudo de {{ $djibrEntidad }}" width="46" height="46" loading="eager">
                    <div class="djibr-portal__institution-text">
                        <span>ENTIDAD ACTIVA</span><strong>{{ $djibrEntidad }}</strong>
                    </div>
                </div>
                <div class="djibr-portal__identity">
                    <span class="djibr-portal__avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($djibrUsuario, 0, 1)) }}</span>
                    <span class="djibr-portal__identity-text"><strong>{{ $djibrUsuario }}</strong><small>{{ $djibrRol }}</small></span>
                </div>
                <form method="POST" action="{{ route('salir', [], false) }}" class="djibr-portal__logout">
                    @csrf
                    <button type="submit" aria-label="Cerrar sesión DJIBR" title="Cerrar sesión DJIBR">
                        <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 2v10M5.5 5.5a9 9 0 1 0 13 0"/></svg>
                    </button>
                </form>
            </div>
        </header>
        <aside class="djibr-portal__sidebar" aria-label="Menú Web Usuario DJIBR">
            <div class="djibr-portal__sidebar-heading">DJIBR</div>
            <nav class="djibr-portal__nav" aria-label="Navegación funcional">
                <a href="{{ route('panel', [], false) }}" @class(['is-active' => request()->routeIs('panel')]) @if(request()->routeIs('panel')) aria-current="page" @endif><span aria-hidden="true">⌂</span><span>Inicio</span></a>
                <a href="{{ route('data', [], false) }}" @class(['is-active' => request()->routeIs('data') || request()->routeIs('data.oyuo')]) @if(request()->routeIs('data') || request()->routeIs('data.oyuo')) aria-current="page" @endif><span aria-hidden="true">▤</span><span>Data</span></a>
                <a href="{{ route('dashboard', [], false) }}" @class(['is-active' => request()->routeIs('dashboard')]) @if(request()->routeIs('dashboard')) aria-current="page" @endif><span aria-hidden="true">▥</span><span>Indicadores</span></a>
                <a href="{{ route('panel', [], false) }}#bloques" title="Reportes por período"><span aria-hidden="true">▣</span><span>Reportes</span></a>
            </nav>
            <div class="djibr-portal__sidebar-bottom">
                @if($djibrCoreUrl)
                    <a href="{{ $djibrCoreUrl }}" class="djibr-portal__core-link" rel="noopener"><span aria-hidden="true">↩</span><span>Plataforma CORE</span></a>
                @endif
                <small>DJIBR · Versión {{ $djibrVersion }}</small>
            </div>
        </aside>
        <main class="djibr-portal__main" id="djibr-contenido" aria-label="Área de trabajo DJIBR">
            <section class="djibr-portal__context" aria-label="Contexto vigente de operación">
                <div>
                    <p class="djibr-portal__eyebrow">SISTEMA / WEB USUARIO</p>
                    <h1>{{ $djibrEsPanel ? 'Panel de seguimiento de DJIBR' : ((request()->routeIs('data') || request()->routeIs('data.oyuo')) ? 'Gestión de Data' : 'Indicadores y reportes DJIBR') }}</h1>
                    <p>{{ $djibrEntidad }}</p>
                </div>
                <div class="djibr-portal__context-right">
                    <span class="djibr-portal__model">{{ $djibrModelo }}</span>
                    <span class="djibr-portal__version">Versión {{ $djibrVersion }}</span>
                </div>
            </section>
            <section class="djibr-portal__workspace" aria-label="Contenido funcional DJIBR">
                {{-- El panel conserva íntegra su matriz y rutas originales; solo se recorta la cabecera legada. --}}
                <div class="djibr-portal__viewport" id="djibr-portal-viewport" data-testid="djibr-portal-viewport">
                    <div class="djibr-stage" id="djibr-stage" data-testid="djibr-stage">
                        @yield('contenido')
                    </div>
                </div>
            </section>
        </main>
    </div>
</body>
@endif
</html>
