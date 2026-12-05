@extends('djibr.layouts.admin')

@section('content')
@php
    $modelos = collect($modelosOperativos ?? [])->values();
@endphp

@push('styles')
<link rel="stylesheet" href="{{ asset('djibr/modelo-operativo/modelo-operativo.css') }}?v={{ file_exists(public_path('djibr/modelo-operativo/modelo-operativo.css')) ? filemtime(public_path('djibr/modelo-operativo/modelo-operativo.css')) : '1' }}">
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
        <aside class="compliance-admin-sidebar" aria-label="Administración DJIBR">
            <div class="compliance-admin-sidebar-head"><strong>Administración</strong><span>Configuración del sistema</span></div>
            <nav class="compliance-admin-nav">
                <a href="{{ route('djibr.admin.dashboard') }}" class="djibr-mo-nav-link">Inicio</a>
                <a href="{{ route('djibr.feriados-nacionales.index') }}" class="djibr-mo-nav-link">Feriados Nacionales</a>
                <a href="{{ route('djibr.modelos.index') }}" class="djibr-mo-nav-link is-active" aria-current="page">Modelo Operativo</a>
                <a href="{{ route('djibr.admin.dashboard', ['panel' => 'catalogo-datos']) }}" class="djibr-mo-nav-link">Catálogo de datos</a>
            </nav>
        </aside>

        <main class="djibr-mo-main">
            <header class="djibr-mo-head">
                <div>
                    <h2>Modelo Operativo</h2>
                    <p>Registra modelos y periodos en DJIBR. La publicación y asignación en CORE se habilitarán tras verificar su contrato de integración.</p>
                </div>
            </header>

            <section class="djibr-mo-content">
                <div id="djibrMoPageMessage" class="djibr-mo-message"></div>

                <div class="djibr-mo-toolbar">
                    <h3>Registro: Modelo Operativo</h3>
                    <button type="button" class="djibr-mo-btn djibr-mo-btn--primary" id="djibrMoCreate">+ Crear modelo operativo</button>
                </div>

                <div class="djibr-mo-table-wrap">
                    <table class="djibr-mo-table">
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
                        <tbody id="djibrMoTableBody">
                            @forelse($modelos as $modelo)
                                @php
                                    $periodos = collect($modelo['periodos'] ?? []);
                                    $anios = $periodos->pluck('anio')->filter()->unique()->sortDesc()->values();
                                @endphp
                                <tr data-model-id="{{ $modelo['id'] }}" data-model='@json($modelo)'>
                                    <td class="col-id"><div class="djibr-mo-id">{{ $modelo['id'] }}</div></td>
                                    <td class="col-years"><div class="djibr-mo-years">{{ $anios->implode(', ') }}</div></td>
                                    <td class="col-periods">
                                        <div class="djibr-mo-periods">
                                            @foreach($periodos->sortByDesc('anio') as $periodo)
                                                <span class="djibr-mo-period-range">{{ \Illuminate\Support\Carbon::parse($periodo['fecha_inicio'])->format('d/m/Y') }} - {{ \Illuminate\Support\Carbon::parse($periodo['fecha_fin'])->format('d/m/Y') }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="col-entity">
                                        <div class="djibr-mo-entity">
                                            <strong>{{ $modelo['tipo_entidad'] }}</strong>
                                            <small>{{ $modelo['nivel_gobierno'] }}</small>
                                        </div>
                                    </td>
                                    <td class="col-name">
                                        <div class="djibr-mo-name" title="{{ $modelo['denominacion'] }}">
                                            <strong>{{ $modelo['denominacion'] }}</strong>
                                        </div>
                                    </td>
                                    <td class="col-actions">
                                        <div class="djibr-mo-actions">
                                            <button type="button" class="djibr-mo-icon" data-action="edit" title="Editar" aria-label="Editar">✎</button>
                                            <button type="button" class="djibr-mo-icon djibr-mo-icon--danger" data-action="delete" title="Eliminar" aria-label="Eliminar">🗑</button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="djibr-mo-empty">No existen modelos operativos registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="djibr-mo-pager">
                    <span>Mostrando 1 a {{ $modelos->count() }} de {{ $modelos->count() }}</span>
                    <span class="djibr-mo-page">‹</span>
                    <span class="djibr-mo-page is-active">1</span>
                    <span class="djibr-mo-page">›</span>
                </div>
            </section>
        </main>
    </section>
</div>

<div class="djibr-mo-modal" id="djibrMoModal" hidden>
    <section class="djibr-mo-dialog" role="dialog" aria-modal="true" aria-labelledby="djibrMoModalTitle">
        <header class="djibr-mo-dialog-head">
            <h3 id="djibrMoModalTitle">Crear Modelo Operativo</h3>
            <div class="djibr-mo-dialog-actions">
                <button type="button" class="djibr-mo-btn djibr-mo-btn--primary" id="djibrMoSaveTop" disabled>Guardar</button>
                <button type="button" class="djibr-mo-btn djibr-mo-btn--light" id="djibrMoClose">Volver</button>
            </div>
        </header>

        <form id="djibrMoForm" class="djibr-mo-form">
            @csrf
            <input type="hidden" id="djibrMoId">

            <div id="djibrMoMessage" class="djibr-mo-message"></div>

            <section class="djibr-mo-card">
                <h4>Datos del Modelo Operativo</h4>

                <div class="djibr-mo-field djibr-mo-denomination">
                    <label for="djibrMoDenominacion">Denominación</label>
                    <input id="djibrMoDenominacion" maxlength="255" required placeholder="Ingrese denominación del modelo operativo">
                </div>

                <div class="djibr-mo-period-row">
                    <div class="djibr-mo-field">
                        <label for="djibrMoTipoEntidad">Tipo de Entidad</label>
                        <select id="djibrMoTipoEntidad" required>
                            <option value="">Seleccione tipo</option>
                            <option value="Pública">Pública</option>
                            <option value="Privada">Privada</option>
                            <option value="Otra">Otra</option>
                        </select>
                    </div>

                    <div class="djibr-mo-field">
                        <label for="djibrMoNivelGobierno">Nivel de Gobierno</label>
                        <select id="djibrMoNivelGobierno" required>
                            <option value="">Seleccione nivel</option>
                            <option value="Gobierno Nacional">Gobierno Nacional</option>
                            <option value="Gobierno Regional">Gobierno Regional</option>
                            <option value="Gobierno Local">Gobierno Local</option>
                            <option value="No aplica">No aplica</option>
                        </select>
                    </div>

                    <div class="djibr-mo-field">
                        <label for="djibrMoAnio">Año</label>
                        <input type="number" id="djibrMoAnio" min="2000" max="2100" value="2026">
                    </div>

                    <div class="djibr-mo-field djibr-mo-date-field">
                        <label id="djibrMoFechaInicioLabel">Fecha Inicio</label>
                        <input type="hidden" id="djibrMoFechaInicio">
                        <button type="button" class="djibr-mo-date-trigger" data-djibr-date="djibrMoFechaInicio" aria-labelledby="djibrMoFechaInicioLabel" aria-haspopup="dialog" aria-expanded="false" aria-controls="djibrMoCalendar"><span class="djibr-mo-date-text">dd/mm/aaaa</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/></svg></button>
                    </div>

                    <div class="djibr-mo-field djibr-mo-date-field">
                        <label id="djibrMoFechaFinLabel">Fecha Fin</label>
                        <input type="hidden" id="djibrMoFechaFin">
                        <button type="button" class="djibr-mo-date-trigger" data-djibr-date="djibrMoFechaFin" aria-labelledby="djibrMoFechaFinLabel" aria-haspopup="dialog" aria-expanded="false" aria-controls="djibrMoCalendar"><span class="djibr-mo-date-text">dd/mm/aaaa</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/></svg></button>
                    </div>

                    <div class="djibr-mo-period-actions" id="djibrMoPeriodActions">
                        <button type="button" class="djibr-mo-btn djibr-mo-btn--primary" id="djibrMoAddPeriodo">Agregar</button>
                        <button type="button" class="djibr-mo-btn djibr-mo-btn--muted" id="djibrMoCancelPeriodoEdit" hidden>Cancelar</button>
                    </div>
                </div>

                <div class="djibr-mo-period-box">
                    <div class="djibr-mo-period-box-title">Períodos anuales del modelo (preparación para Web Usuario)</div>
                    <div class="djibr-mo-table-wrap">
                        <table class="djibr-mo-table">
                            <thead>
                                <tr>
                                    <th class="col-id">ID</th>
                                    <th>Año</th>
                                    <th>Fecha Inicio</th>
                                    <th>Fecha Fin</th>
                                    <th class="col-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="djibrMoPeriodosBody">
                                <tr><td colspan="5" class="djibr-mo-empty">Agregue al menos un periodo.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </form>
    </section>
</div>

<div class="djibr-mo-modal" id="djibrMoDeleteModal" hidden>
    <section class="djibr-mo-dialog djibr-mo-delete-dialog" role="dialog" aria-modal="true" aria-labelledby="djibrMoDeleteTitle">
        <header class="djibr-mo-dialog-head"><h3 id="djibrMoDeleteTitle">Eliminar Modelo Operativo</h3></header>
        <div class="djibr-mo-form">
            <section class="djibr-mo-card">
                <p class="djibr-mo-delete-description">
                    ¿Confirma eliminar el modelo operativo <strong id="djibrMoDeleteName"></strong>?
                    La desactivación será lógica, conservará trazabilidad y no eliminará datos históricos.
                </p>
            </section>
            <div class="djibr-mo-delete-actions">
                <button type="button" class="djibr-mo-btn djibr-mo-btn--light" id="djibrMoDeleteCancel">Cancelar</button>
                <button type="button" class="djibr-mo-btn djibr-mo-btn--primary" id="djibrMoDeleteConfirm">Eliminar</button>
            </div>
        </div>
    </section>
</div>


<!-- Calendario de DJIBR: un solo cuadro compartido entre las dos fechas del período. -->
<div class="djibr-mo-calendar" id="djibrMoCalendar" role="dialog" aria-label="Seleccionar fecha" aria-modal="false" hidden>
    <div class="djibr-mo-calendar-head">
        <button type="button" class="djibr-mo-calendar-nav" id="djibrMoCalPrev" aria-label="Mes anterior">&#8249;</button>
        <select class="djibr-mo-calendar-select" id="djibrMoCalMonth" aria-label="Mes"></select>
        <select class="djibr-mo-calendar-select year" id="djibrMoCalYear" aria-label="Año"></select>
        <button type="button" class="djibr-mo-calendar-nav" id="djibrMoCalNext" aria-label="Mes siguiente">&#8250;</button>
    </div>
    <div class="djibr-mo-calendar-week" aria-hidden="true"><span>Lu</span><span>Ma</span><span>Mi</span><span>Ju</span><span>Vi</span><span>Sá</span><span>Do</span></div>
    <div class="djibr-mo-calendar-grid" id="djibrMoCalGrid" role="grid" aria-label="Días del mes"></div>
    <div class="djibr-mo-calendar-footer">
        <button type="button" class="djibr-mo-calendar-action" id="djibrMoCalToday">Hoy</button>
        <span class="djibr-mo-calendar-hint">Formato: dd/mm/aaaa</span>
        <button type="button" class="djibr-mo-calendar-action" id="djibrMoCalClear">Limpiar</button>
    </div>
</div>

<div id="djibrMoRuntime" data-csrf-token="{{ csrf_token() }}" data-endpoint="{{ route('djibr.modelos.store', [], false) }}" hidden></div>

@push('scripts')
<script src="{{ asset('djibr/modelo-operativo/modelo-operativo.js') }}?v={{ file_exists(public_path('djibr/modelo-operativo/modelo-operativo.js')) ? filemtime(public_path('djibr/modelo-operativo/modelo-operativo.js')) : '1' }}" defer></script>
@endpush
@endsection
