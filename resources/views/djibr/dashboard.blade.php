@extends('djibr.layouts.admin')

@section('content')
@php
    $inicioDashboard = $inicioDashboardData ?? [];
    $distribucion = data_get($inicioDashboard, 'distribucion', []);
    $distRawTotal = (int) data_get($distribucion, 'principal', 0)
        + (int) data_get($distribucion, 'secundario', 0)
        + (int) data_get($distribucion, 'tecnico', 0);

    $panelesBase = [
        'boton-1' => ['Boton 1', 'Lienzo base listo para desarrollo funcional posterior.'],
        'boton-2' => ['Boton 2', 'Lienzo base listo para desarrollo funcional posterior.'],
        'boton-3' => ['Boton 3', 'Lienzo base listo para desarrollo funcional posterior.'],
        'modelo-operativo' => ['Modelo Operativo', 'Gestión de modelos y períodos anuales en la base DJIBR.'],
        'catalogo-datos' => ['Catálogo de datos', 'Base preparada para administrar catÃ¡logos y opciones desde la BD propia del proyecto.'],
    ];
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('djibr/shared/djibr-admin-dashboard-csp.css') }}?v=1">
@endpush

<div class="compliance-admin-wrap" data-compliance-menu-root>
    <section class="compliance-admin-hero">
        <div class="compliance-admin-titlebox">
            <p class="compliance-admin-kicker">Administración</p>
            <h1>{{ $systemHeroTitle ?? $systemName }}</h1>
        </div>
        <div class="compliance-admin-hero-actions">
                        <div class="platform-core-control" data-platform-core-control>
                <a class="compliance-admin-pill compliance-admin-pill--cyan" href="{{ $coreUrl }}" target="_top" rel="noopener noreferrer">Plataforma Core</a>
            </div>
        </div>
    </section>


    <section class="compliance-admin-shell">
        <aside class="compliance-admin-sidebar" aria-label="Menú de administraciÃ³n {{ $systemName }}">
            <div class="compliance-admin-sidebar-head">
                <strong>Administración</strong>
                <span>Configuración del sistema</span>
            </div>
            <nav class="compliance-admin-nav">
                <button type="button" class="is-active" data-compliance-nav="inicio" data-compliance-target="inicio">Inicio</button>


                <button type="button" data-djibr-admin-url="{{ route('djibr.feriados-nacionales.index', [], false) }}">Feriados Nacionales</button>
                <button type="button" data-djibr-admin-url="{{ route('djibr.modelos.index', [], false) }}">Modelo Operativo</button>
                <button type="button" data-compliance-nav="catalogo-datos" data-compliance-target="catalogo-datos">Catálogo de datos</button>
            </nav>
        </aside>

        <main class="compliance-admin-panel">
            <div class="compliance-panel-view is-active" data-compliance-panel="inicio">
                <header class="compliance-panel-header">
                    <div>
                        <h2>Inicio - Auditor CEO - Dashboard Ejecutivo {{ $systemDashboardTitle ?? $systemDisplayName ?? $systemName }}</h2>
                        <p>KPIs técnicos, operativos y preparaciÃ³n SaaS con datos reales del sistema.</p>
                    </div>
                </header>

                <section class="cumplio-ceo-stage">
                    <section class="cumplio-ceo-kpis">
                        <article class="cumplio-ceo-kpi"><div class="cumplio-ceo-kpi-top"><span class="cumplio-ceo-ico">MO</span><span class="cumplio-ceo-flag ok">DJIBR</span></div><label>Modelos</label><strong>{{ (int) data_get($inicioDashboard, 'modelos_total', 0) }}</strong><small>Operativos</small></article>
                        <article class="cumplio-ceo-kpi"><div class="cumplio-ceo-kpi-top"><span class="cumplio-ceo-ico">C</span><span class="cumplio-ceo-flag ok">Real</span></div><label>Catálogos</label><strong>{{ (int) data_get($inicioDashboard, 'catalogos_total', 0) }}</strong><small>Base del sistema</small></article>
                        <article class="cumplio-ceo-kpi"><div class="cumplio-ceo-kpi-top"><span class="cumplio-ceo-ico">O</span><span class="cumplio-ceo-flag ok">Real</span></div><label>Opciones</label><strong>{{ (int) data_get($inicioDashboard, 'opciones_total', 0) }}</strong><small>Datos parametrizables</small></article>
                        <article class="cumplio-ceo-kpi"><div class="cumplio-ceo-kpi-top"><span class="cumplio-ceo-ico">A</span><span class="cumplio-ceo-flag ok">Real</span></div><label>Auditoria</label><strong>{{ (int) data_get($inicioDashboard, 'auditoria_total', 0) }}</strong><small>Eventos registrados</small></article>
                        <article class="cumplio-ceo-kpi"><div class="cumplio-ceo-kpi-top"><span class="cumplio-ceo-ico">T</span><span class="cumplio-ceo-flag ok">BD</span></div><label>Tablas</label><strong>{{ (int) data_get($inicioDashboard, 'tablas_total', 0) }}</strong><small>Propias del sistema</small></article>
                        <article class="cumplio-ceo-kpi"><div class="cumplio-ceo-kpi-top"><span class="cumplio-ceo-ico">C</span><span class="cumplio-ceo-flag ok">BD</span></div><label>Campos</label><strong>{{ (int) data_get($inicioDashboard, 'campos_total', 0) }}</strong><small>Columnas</small></article>
                    </section>

                    <section class="cumplio-ceo-grid">
                        <article class="cumplio-ceo-card">
                            <div class="cumplio-ceo-pad">
                                <div class="cumplio-ceo-head"><h3>Ficha tecnica del sistema</h3><span>Stack real</span></div>
                                <div class="cumplio-ceo-tech-grid">
                                    <div class="cumplio-ceo-tech pg"><span class="cumplio-ceo-tech-icon">PG</span><label>Base de datos</label><strong>PostgreSQL</strong><small>{{ data_get($inicioDashboard, 'postgres_version_corta', 'PostgreSQL') }} - {{ data_get($inicioDashboard, 'database_name', '-') }}</small></div>
                                    <div class="cumplio-ceo-tech laravel"><span class="cumplio-ceo-tech-icon">Lv</span><label>Framework</label><strong>Laravel</strong><small>{{ data_get($inicioDashboard, 'laravel_version', 'N/D') }}</small></div>
                                    <div class="cumplio-ceo-tech php"><span class="cumplio-ceo-tech-icon">PHP</span><label>Lenguaje</label><strong>PHP</strong><small>{{ data_get($inicioDashboard, 'php_version', 'N/D') }}</small></div>
                                    <div class="cumplio-ceo-tech schema"><span class="cumplio-ceo-tech-icon">DB</span><label>Esquema</label><strong>{{ data_get($inicioDashboard, 'schema', 'public') }}</strong><small>{{ (int) data_get($inicioDashboard, 'tablas_total', 0) }} tablas propias - {{ (int) data_get($inicioDashboard, 'campos_total', 0) }} campos</small></div>
                                    <div class="cumplio-ceo-tech routes"><span class="cumplio-ceo-tech-icon">RT</span><label>Rutas</label><strong>{{ (int) data_get($inicioDashboard, 'rutas_total', 0) }}</strong><small>Endpoints Laravel</small></div>
                                </div>
                            </div>
                        </article>

                        <article class="cumplio-ceo-card">
                            <div class="cumplio-ceo-pad">
                                <div class="cumplio-ceo-head"><h3>Semaforo tecnico</h3><span>Total {{ $distRawTotal }}</span></div>
                                <div class="cumplio-ceo-health">
                                    <div class="cumplio-ceo-health-item"><div><strong>BD</strong><small>Conectada</small></div><span class="cumplio-ceo-flag ok">{{ data_get($inicioDashboard, 'estado.bd', 'OK') }}</span></div>
                                    <div class="cumplio-ceo-health-item"><div><strong>Catálogos</strong><small>Configuración base</small></div><span class="cumplio-ceo-flag info">{{ (int) data_get($inicioDashboard, 'catalogos_total', 0) }}</span></div>
                                    <div class="cumplio-ceo-health-item"><div><strong>Opciones</strong><small>Valores base</small></div><span class="cumplio-ceo-flag info">{{ (int) data_get($inicioDashboard, 'opciones_total', 0) }}</span></div>
                                    <div class="cumplio-ceo-health-item"><div><strong>CORE KPIs</strong><small>Pendiente</small></div><span class="cumplio-ceo-flag warn">{{ data_get($inicioDashboard, 'estado.core', 'CORE') }}</span></div>
                                </div>
                            </div>
                        </article>
                    </section>
                </section>
            </div>
            <div class="compliance-panel-view" data-compliance-panel="modelo-operativo" hidden>
                <header class="compliance-panel-header"><div>
                    <h2>Modelo Operativo</h2><p>Creación, edición y desactivación de modelos DJIBR; publicación CORE pendiente.</p>
                </div></header>
                <div class="compliance-canvas-empty"><div>
                    <h3>Registro de modelos operativos DJIBR</h3>
                    <p>La gestión de denominación, tipo de entidad, nivel de gobierno y períodos ya cuenta con una pantalla dedicada. La publicación a CORE todavía no está habilitada.</p>
                    <p class="djibr-csp-model-link"><a href="{{ route('djibr.modelos.index', [], false) }}" class="compliance-admin-pill compliance-admin-pill--cyan">Abrir Modelo Operativo</a></p>
                </div></div>
            </div>
            <div class="compliance-panel-view" data-compliance-panel="catalogo-datos" hidden>
                <header class="compliance-panel-header"><div>
                    <h2>Catálogo de datos DJIBR</h2><p>Consulta real de las tablas administrativas en PostgreSQL Docker. Vista de solo lectura en esta fase.</p>
                </div></header>
                <div class="cumplio-ceo-card" class="djibr-csp-catalog-card">
                    @if($catalogos->isEmpty())
                        <p class="djibr-csp-catalog-intro">Aún no hay catálogos registrados. La estructura ya está disponible; no se importaron datos de la instalación anterior.</p>
                    @else
                        <div class="djibr-csp-catalog-scroll">
                        <table class="djibr-csp-catalog-table">
                            <thead><tr class="djibr-csp-catalog-head"><th class="djibr-csp-catalog-cell">Código</th><th class="djibr-csp-catalog-cell">Catálogo</th><th class="djibr-csp-catalog-cell">Opciones</th><th class="djibr-csp-catalog-cell">Estado</th></tr></thead>
                            <tbody>@foreach($catalogos as $catalogo)
                                <tr class="djibr-csp-catalog-row">
                                    <td class="djibr-csp-catalog-cell">{{ $catalogo->codigo }}</td><td class="djibr-csp-catalog-cell">{{ $catalogo->nombre }}</td>
                                    <td class="djibr-csp-catalog-cell">{{ $catalogo->opciones_count }}</td>
                                    <td class="djibr-csp-catalog-cell">{{ $catalogo->activo ? 'Activo' : 'Inactivo' }}</td>
                                </tr>
                            @endforeach</tbody>
                        </table></div>
                    @endif
                </div>
            </div>
        </main>
    </section>
</div>
@endsection
