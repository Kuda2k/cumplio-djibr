@extends('dji.layouts.admin')

@section('content')
@php
    $modelos = collect($modelosOperativos ?? [])->values();
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('dji/modelo-operativo/modelo-operativo.css') }}?v={{ file_exists(public_path('dji/modelo-operativo/modelo-operativo.css')) ? filemtime(public_path('dji/modelo-operativo/modelo-operativo.css')) : '1' }}">
@endpush

<div class="compliance-admin-wrap">
    <header class="compliance-admin-hero">
        <div>
            <div class="compliance-admin-kicker">ADMINISTRACIÓN</div>
            <h1>{{ $systemHeroTitle ?? $systemDisplayName ?? $systemName }}</h1>
        </div>

        <div class="compliance-admin-hero-actions">
            <a href="{{ $coreUrl ?? 'https://core.test/sistemas' }}" class="compliance-admin-pill compliance-admin-pill--blue">Plataforma Core</a>
        </div>
    </header>

    <section class="compliance-admin-shell">
        <aside class="compliance-admin-sidebar" aria-label="Administración DJI">
            <div class="compliance-admin-sidebar-head"><strong>Administración</strong><span>Configuración del sistema</span></div>
            <nav class="compliance-admin-nav">
                <a href="{{ route('dji.admin.dashboard') }}" class="dji-mo-nav-link">Inicio</a>
                <a href="{{ route('dji.feriados-nacionales.index') }}" class="dji-mo-nav-link">Feriados Nacionales</a>
                <a href="{{ route('dji.modelos.index') }}" class="dji-mo-nav-link is-active" aria-current="page">Modelo Operativo</a>
                <a href="{{ route('dji.admin.dashboard', ['panel' => 'catalogo-datos']) }}" class="dji-mo-nav-link">Catálogo de datos</a>
            </nav>
        </aside>

        <main class="dji-mo-main">
            <header class="dji-mo-head">
                <div>
                    <h2>Modelo Operativo</h2>
                    <p>Registra modelos y periodos en DJI. La publicación y asignación en CORE se habilitarán tras verificar su contrato de integración.</p>
                </div>
            </header>

            <section class="dji-mo-content">
                <div id="djiMoPageMessage" class="dji-mo-message"></div>

                <div class="dji-mo-toolbar">
                    <h3>Registro: Modelo Operativo</h3>
                    <button type="button" class="dji-mo-btn dji-mo-btn--primary" id="djiMoCreate">+ Crear modelo operativo</button>
                </div>

                <div class="dji-mo-table-wrap">
                    <table class="dji-mo-table">
                        <thead>
                            <tr>
                                <th class="col-id">ID</th>
                                <th class="col-years">Años</th>
                                <th class="col-periods">Periodos</th>
                                <th class="col-entity">Tipo de Entidad<br>Nivel de Gobierno</th>
                                <th class="col-name">Denominación</th>
                                <th class="col-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="djiMoTableBody">
                            @forelse($modelos as $modelo)
                                @php
                                    $periodos = collect($modelo['periodos'] ?? []);
                                    $anios = $periodos->pluck('anio')->filter()->unique()->sortDesc()->values();
                                @endphp
                                <tr data-model-id="{{ $modelo['id'] }}" data-model='@json($modelo)'>
                                    <td class="col-id"><div class="dji-mo-id">{{ $modelo['id'] }}</div></td>
                                    <td class="col-years"><div class="dji-mo-years">{{ $anios->implode(', ') }}</div></td>
                                    <td class="col-periods">
                                        <div class="dji-mo-periods">
                                            @foreach($periodos->sortByDesc('anio') as $periodo)
                                                <span class="dji-mo-period-range">{{ \Illuminate\Support\Carbon::parse($periodo['fecha_inicio'])->format('d/m/Y') }} - {{ \Illuminate\Support\Carbon::parse($periodo['fecha_fin'])->format('d/m/Y') }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="col-entity">
                                        <div class="dji-mo-entity">
                                            <strong>{{ $modelo['tipo_entidad'] }}</strong>
                                            <small>{{ $modelo['nivel_gobierno'] }}</small>
                                        </div>
                                    </td>
                                    <td class="col-name">
                                        <div class="dji-mo-name" title="{{ $modelo['denominacion'] }}">
                                            <strong>{{ $modelo['denominacion'] }}</strong>
                                        </div>
                                    </td>
                                    <td class="col-actions">
                                        <div class="dji-mo-actions">
                                            <button type="button" class="dji-mo-icon" data-action="edit" title="Editar" aria-label="Editar">✎</button>
                                            <button type="button" class="dji-mo-icon dji-mo-icon--danger" data-action="delete" title="Eliminar" aria-label="Eliminar">🗑</button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="dji-mo-empty">No existen modelos operativos registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="dji-mo-pager">
                    <span>Mostrando 1 a {{ $modelos->count() }} de {{ $modelos->count() }}</span>
                    <span class="dji-mo-page">‹</span>
                    <span class="dji-mo-page is-active">1</span>
                    <span class="dji-mo-page">›</span>
                </div>
            </section>
        </main>
    </section>
</div>

<div class="dji-mo-modal" id="djiMoModal" hidden>
    <section class="dji-mo-dialog" role="dialog" aria-modal="true" aria-labelledby="djiMoModalTitle">
        <header class="dji-mo-dialog-head">
            <h3 id="djiMoModalTitle">Crear Modelo Operativo</h3>
            <div class="dji-mo-dialog-actions">
                <button type="button" class="dji-mo-btn dji-mo-btn--primary" id="djiMoSaveTop" disabled>Guardar</button>
                <button type="button" class="dji-mo-btn dji-mo-btn--light" id="djiMoClose">Volver</button>
            </div>
        </header>

        <form id="djiMoForm" class="dji-mo-form">
            @csrf
            <input type="hidden" id="djiMoId">

            <div id="djiMoMessage" class="dji-mo-message"></div>

            <section class="dji-mo-card">
                <h4>Datos del Modelo Operativo</h4>

                <div class="dji-mo-field dji-mo-denomination">
                    <label for="djiMoDenominacion">Denominación</label>
                    <input id="djiMoDenominacion" maxlength="255" required placeholder="Ingrese denominación del modelo operativo">
                </div>

                <div class="dji-mo-period-row">
                    <div class="dji-mo-field">
                        <label for="djiMoTipoEntidad">Tipo de Entidad</label>
                        <select id="djiMoTipoEntidad" required>
                            <option value="">Seleccione tipo</option>
                            <option value="Pública">Pública</option>
                            <option value="Privada">Privada</option>
                            <option value="Otra">Otra</option>
                        </select>
                    </div>

                    <div class="dji-mo-field">
                        <label for="djiMoNivelGobierno">Nivel de Gobierno</label>
                        <select id="djiMoNivelGobierno" required>
                            <option value="">Seleccione nivel</option>
                            <option value="Gobierno Nacional">Gobierno Nacional</option>
                            <option value="Gobierno Regional">Gobierno Regional</option>
                            <option value="Gobierno Local">Gobierno Local</option>
                            <option value="No aplica">No aplica</option>
                        </select>
                    </div>

                    <div class="dji-mo-field">
                        <label for="djiMoAnio">Año</label>
                        <input type="number" id="djiMoAnio" min="2000" max="2100" value="2026">
                    </div>

                    <div class="dji-mo-field dji-mo-date-field">
                        <label id="djiMoFechaInicioLabel">Fecha Inicio</label>
                        <input type="hidden" id="djiMoFechaInicio">
                        <button type="button" class="dji-mo-date-trigger" data-dji-date="djiMoFechaInicio" aria-labelledby="djiMoFechaInicioLabel" aria-haspopup="dialog" aria-expanded="false" aria-controls="djiMoCalendar"><span class="dji-mo-date-text">dd/mm/aaaa</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/></svg></button>
                    </div>

                    <div class="dji-mo-field dji-mo-date-field">
                        <label id="djiMoFechaFinLabel">Fecha Fin</label>
                        <input type="hidden" id="djiMoFechaFin">
                        <button type="button" class="dji-mo-date-trigger" data-dji-date="djiMoFechaFin" aria-labelledby="djiMoFechaFinLabel" aria-haspopup="dialog" aria-expanded="false" aria-controls="djiMoCalendar"><span class="dji-mo-date-text">dd/mm/aaaa</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/></svg></button>
                    </div>

                    <div class="dji-mo-period-actions" id="djiMoPeriodActions">
                        <button type="button" class="dji-mo-btn dji-mo-btn--primary" id="djiMoAddPeriodo">Agregar</button>
                        <button type="button" class="dji-mo-btn dji-mo-btn--muted" id="djiMoCancelPeriodoEdit" hidden>Cancelar</button>
                    </div>
                </div>

                <div class="dji-mo-period-box">
                    <div class="dji-mo-period-box-title">Períodos anuales del modelo (preparación para Web Usuario)</div>
                    <div class="dji-mo-table-wrap">
                        <table class="dji-mo-table">
                            <thead>
                                <tr>
                                    <th class="col-id">ID</th>
                                    <th>Año</th>
                                    <th>Fecha Inicio</th>
                                    <th>Fecha Fin</th>
                                    <th class="col-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="djiMoPeriodosBody">
                                <tr><td colspan="5" class="dji-mo-empty">Agregue al menos un periodo.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </form>
    </section>
</div>

<div class="dji-mo-modal" id="djiMoDeleteModal" hidden>
    <section class="dji-mo-dialog dji-mo-delete-dialog" role="dialog" aria-modal="true" aria-labelledby="djiMoDeleteTitle">
        <header class="dji-mo-dialog-head"><h3 id="djiMoDeleteTitle">Eliminar Modelo Operativo</h3></header>
        <div class="dji-mo-form">
            <section class="dji-mo-card">
                <p class="dji-mo-delete-description">
                    ¿Confirma eliminar el modelo operativo <strong id="djiMoDeleteName"></strong>?
                    La desactivación será lógica, conservará trazabilidad y no eliminará datos históricos.
                </p>
            </section>
            <div class="dji-mo-delete-actions">
                <button type="button" class="dji-mo-btn dji-mo-btn--light" id="djiMoDeleteCancel">Cancelar</button>
                <button type="button" class="dji-mo-btn dji-mo-btn--primary" id="djiMoDeleteConfirm">Eliminar</button>
            </div>
        </div>
    </section>
</div>


<!-- Calendario de DJI: un solo cuadro compartido entre las dos fechas del período. -->
<div class="dji-mo-calendar" id="djiMoCalendar" role="dialog" aria-label="Seleccionar fecha" aria-modal="false" hidden>
    <div class="dji-mo-calendar-head">
        <button type="button" class="dji-mo-calendar-nav" id="djiMoCalPrev" aria-label="Mes anterior">&#8249;</button>
        <select class="dji-mo-calendar-select" id="djiMoCalMonth" aria-label="Mes"></select>
        <select class="dji-mo-calendar-select year" id="djiMoCalYear" aria-label="Año"></select>
        <button type="button" class="dji-mo-calendar-nav" id="djiMoCalNext" aria-label="Mes siguiente">&#8250;</button>
    </div>
    <div class="dji-mo-calendar-week" aria-hidden="true"><span>Lu</span><span>Ma</span><span>Mi</span><span>Ju</span><span>Vi</span><span>Sá</span><span>Do</span></div>
    <div class="dji-mo-calendar-grid" id="djiMoCalGrid" role="grid" aria-label="Días del mes"></div>
    <div class="dji-mo-calendar-footer">
        <button type="button" class="dji-mo-calendar-action" id="djiMoCalToday">Hoy</button>
        <span class="dji-mo-calendar-hint">Formato: dd/mm/aaaa</span>
        <button type="button" class="dji-mo-calendar-action" id="djiMoCalClear">Limpiar</button>
    </div>
</div>

<div id="djiMoRuntime" data-csrf-token="{{ csrf_token() }}" data-endpoint="{{ route('dji.modelos.store', [], false) }}" hidden></div>

@push('scripts')
<script src="{{ asset('dji/modelo-operativo/modelo-operativo.js') }}?v={{ file_exists(public_path('dji/modelo-operativo/modelo-operativo.js')) ? filemtime(public_path('dji/modelo-operativo/modelo-operativo.js')) : '1' }}" defer></script>
@endpush
@endsection
