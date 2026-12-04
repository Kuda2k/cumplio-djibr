@extends('layouts.shell')

@section('contenido')
@if(session('dji.embedded', false) === true)
    <div class="dji-gia" data-dji-gia-root data-testid="dji-panel-embebido">
        @include('panel.partials.institucion', ['panel' => $panel])
        <section class="dji-gia__funcional" aria-label="Reportes DJI por año habilitado">
            <div class="dji-gia__anios" aria-label="Reportes y formularios por año" data-testid="bloques" data-years-count="{{ count($panel->bloques) }}" tabindex="0">
                @forelse($panel->bloques as $bloque)
                    <section class="dji-gia__anio" aria-label="Año habilitado {{ $bloque->anio }}">
                        @php
                            $cumplimientoAnual = $cumplimientoPorAnio[$bloque->anio] ?? null;
                        @endphp
                        <div class="dji-gia__cumplimiento{{ $cumplimientoAnual === null ? '' : ' dji-gia__pct-'.max(0, min(100, (int) $cumplimientoAnual)) }}" role="group" aria-label="Nivel de cumplimiento DJI del año {{ $bloque->anio }}: {{ $cumplimientoAnual === null ? 'sin datos completos' : $cumplimientoAnual.' por ciento' }}">
                            <div class="dji-gia__cumplimiento-escala">
                                <div class="dji-gia__cumplimiento-pista" aria-hidden="true"></div>
                                @if($cumplimientoAnual !== null)
                                    <span class="dji-gia__cumplimiento-valor" aria-hidden="true">{{ $cumplimientoAnual }}%</span>
                                @else
                                    <span class="dji-gia__cumplimiento-vacio" aria-hidden="true">—</span>
                                @endif
                            </div>
                            <span class="dji-gia__cumplimiento-etiqueta">Nivel de Cumplimiento</span>
                        </div>
                        <h2 class="dji-gia__anio-titulo"><a href="{{ route('data', ['anio' => $bloque->anio], false) }}" title="Abrir Data del año {{ $bloque->anio }}" aria-label="Año {{ $bloque->anio }}, {{ $bloque->total }} registros; ir a Gestión de Data"><svg class="dji-gia__anio-calendario" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/></svg>{{ $bloque->anio }} ({{ $bloque->total }})</a></h2>
                        <div class="dji-gia__anio-filas">
                            @foreach($bloque->filas as $fila)
                                @php
                                    $op = $fila->op;
                                    $djiPosiciones = collect($fila->botones)->keyBy('posicion');
                                @endphp
                                <div class="dji-gia__fila" data-oportunidad="{{ $op->slug() }}">
                                    <div class="dji-gia__oportunidad">{{ $op->pestana() }}</div>
                                    <div class="dji-gia__botones">
                                        @foreach(['izq','centro','medio','der'] as $posicion)
                                            @if($djiPosiciones->has($posicion))
                                                @php($boton = $djiPosiciones->get($posicion))
                                                <x-dji.report-button :boton="$boton" :tema="$op->slug()" :testid="'bloque-'.$bloque->anio.'-btn-'.$op->value.'-'.$boton->tipo"/>
                                            @else
                                                <span class="dji-gia__report-empty" aria-hidden="true"></span>
                                            @endif
                                        @endforeach
                                    </div>
                                    <div class="dji-gia__gauge" aria-label="Indicador {{ $op->pestana() }} del año {{ $bloque->anio }}">
                                        <x-dji.gauge :pct="$fila->pct" :valor="$fila->gauge" :op="$op"/>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <p class="dji-gia__vacio">Esta entidad no tiene años habilitados para DJI.</p>
                @endforelse
            </div>
            {{-- Visor de reportes: mismo flujo de presentación; contenido propio por tipo. --}}
            <section class="dji-monitoreo-host" data-dji-monitoreo-host hidden aria-label="Vista de Reportes DJI">
                <div class="dji-monitoreo-host__toolbar">
                    <div><span class="dji-monitoreo-host__eyebrow">REPORTE DJI</span><strong data-dji-monitoreo-title>Reporte DJI</strong></div>
                    <div class="dji-monitoreo-host__actions">
                        <button type="button" data-dji-monitoreo-back>Volver</button>
                        <a href="#" target="_blank" rel="noopener noreferrer" data-dji-monitoreo-pdf>Generar PDF</a>
                    </div>
                </div>
                <div class="dji-monitoreo-host__cargando" data-dji-report-loading hidden role="status" aria-live="polite">Cargando reporte seleccionado…</div>
                <iframe title="Contenido de Reportes DJI" data-dji-monitoreo-frame referrerpolicy="same-origin" loading="eager"></iframe>
            </section>
            {{-- Patrón de exportación GIA: overlay + progreso + cancelación. --}}
            <div class="dji-gia-report-export-overlay" data-dji-pdf-export-overlay hidden aria-hidden="true">
                <div class="dji-gia-report-export-overlay__backdrop"></div>
                <section class="dji-gia-report-export-overlay__panel" role="dialog" aria-modal="true" aria-labelledby="djiPdfExportTitle">
                    <div class="dji-gia-report-export-overlay__spinner" aria-hidden="true"></div>
                    <div class="dji-gia-report-export-overlay__context">DJI · PDF</div>
                    <h2 id="djiPdfExportTitle">Generando reporte</h2>
                    <p class="dji-gia-report-export-overlay__status" data-dji-pdf-export-status>Preparando archivo PDF...</p>
                    <p class="dji-gia-report-export-overlay__progress" data-dji-pdf-export-progress>Procesando descarga...</p>
                    <p class="dji-gia-report-export-overlay__message">La descarga se iniciará automáticamente cuando el documento esté listo.</p>
                    <p class="dji-gia-report-export-overlay__helper">No cierre esta ventana ni actualice la página.</p>
                    <button type="button" class="dji-gia-report-export-overlay__cancel" data-dji-pdf-export-cancel>Cancelar</button>
                </section>
            </div>
        </section>
    </div>
@else
    <div class="dji-card" data-testid="panel-card"></div>

    <x-dji.info-block :panel="$panel"/>
    <x-dji.estado-chart :panel="$panel"/>

    <div class="dji-logo" data-testid="entidad-logo">
        <img src="{{ $panel->entidad->logoSrc() }}" alt="Logo de {{ $panel->entidad->nombre }}">
    </div>
    <x-dji.menu-icons :total="$panel->totalRegistros"/>

    <div class="dji-reportes" data-testid="reportes-label">Reportes<br>Cuantitativo<br>&amp; Cualitativo</div>

    @if (collect($panel->bloques)->every(fn ($b) => $b->sinCarga))
        <div class="dji-sin-reportes" data-testid="panel-sin-reportes">
            <p class="dji-sin-reportes__texto">Aún no hay reportes cargados</p>
            @if ($panel->puede->operar)
                <a class="dji-boton dji-boton--primario" href="{{ url('/data') }}" data-testid="panel-ir-a-data">Ir a Data</a>
            @endif
        </div>
    @endif

    <div class="dji-bloques" data-testid="bloques">
        <div class="dji-bloques__interior" @if ($panel->zoomBloques()) data-zoom="{{ $panel->zoomBloques() }}" @endif>
            @foreach ($panel->bloques as $i => $bloque)
                <x-dji.year-block :bloque="$bloque" :indice="$i"/>
            @endforeach
        </div>
    </div>
@endif
@endsection
