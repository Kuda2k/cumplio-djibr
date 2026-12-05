@extends('layouts.shell')

@section('contenido')
@if(session('djibr.embedded', false) === true)
    <div class="djibr-gia" data-djibr-gia-root data-testid="djibr-panel-embebido">
        @include('panel.partials.institucion', ['panel' => $panel])
        <section class="djibr-gia__funcional" aria-label="Reportes DJIBR por año habilitado">
            <div class="djibr-gia__anios" aria-label="Reportes y formularios por año" data-testid="bloques" data-years-count="{{ count($panel->bloques) }}" tabindex="0">
                @forelse($panel->bloques as $bloque)
                    <section class="djibr-gia__anio" aria-label="Año habilitado {{ $bloque->anio }}">
                        @php
                            $cumplimientoAnual = $cumplimientoPorAnio[$bloque->anio] ?? null;
                        @endphp
                        <div class="djibr-gia__cumplimiento{{ $cumplimientoAnual === null ? '' : ' djibr-gia__pct-'.max(0, min(100, (int) $cumplimientoAnual)) }}" role="group" aria-label="Nivel de cumplimiento DJIBR del año {{ $bloque->anio }}: {{ $cumplimientoAnual === null ? 'sin datos completos' : $cumplimientoAnual.' por ciento' }}">
                            <div class="djibr-gia__cumplimiento-escala">
                                <div class="djibr-gia__cumplimiento-pista" aria-hidden="true"></div>
                                @if($cumplimientoAnual !== null)
                                    <span class="djibr-gia__cumplimiento-valor" aria-hidden="true">{{ $cumplimientoAnual }}%</span>
                                @else
                                    <span class="djibr-gia__cumplimiento-vacio" aria-hidden="true">—</span>
                                @endif
                            </div>
                            <span class="djibr-gia__cumplimiento-etiqueta">Nivel de Cumplimiento</span>
                        </div>
                        <h2 class="djibr-gia__anio-titulo"><a href="{{ route('data', ['anio' => $bloque->anio], false) }}" title="Abrir Data del año {{ $bloque->anio }}" aria-label="Año {{ $bloque->anio }}, {{ $bloque->total }} registros; ir a Gestión de Data"><svg class="djibr-gia__anio-calendario" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/></svg>{{ $bloque->anio }} ({{ $bloque->total }})</a></h2>
                        <div class="djibr-gia__anio-filas">
                            @foreach($bloque->filas as $fila)
                                @php
                                    $op = $fila->op;
                                    $djibrPosiciones = collect($fila->botones)->keyBy('posicion');
                                @endphp
                                <div class="djibr-gia__fila" data-oportunidad="{{ $op->slug() }}">
                                    <div class="djibr-gia__oportunidad">{{ $op->pestana() }}</div>
                                    <div class="djibr-gia__botones">
                                        @foreach(['izq','centro','medio','der'] as $posicion)
                                            @if($djibrPosiciones->has($posicion))
                                                @php($boton = $djibrPosiciones->get($posicion))
                                                <x-djibr.report-button :boton="$boton" :tema="$op->slug()" :testid="'bloque-'.$bloque->anio.'-btn-'.$op->value.'-'.$boton->tipo"/>
                                            @else
                                                <span class="djibr-gia__report-empty" aria-hidden="true"></span>
                                            @endif
                                        @endforeach
                                    </div>
                                    <div class="djibr-gia__gauge" aria-label="Indicador {{ $op->pestana() }} del año {{ $bloque->anio }}">
                                        <x-djibr.gauge :pct="$fila->pct" :valor="$fila->gauge" :op="$op"/>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @empty
                    <p class="djibr-gia__vacio">Esta entidad no tiene años habilitados para DJIBR.</p>
                @endforelse
            </div>
            {{-- Visor de reportes: mismo flujo de presentación; contenido propio por tipo. --}}
            <section class="djibr-monitoreo-host" data-djibr-monitoreo-host hidden aria-label="Vista de Reportes DJIBR">
                <div class="djibr-monitoreo-host__toolbar">
                    <div><span class="djibr-monitoreo-host__eyebrow">REPORTE DJIBR</span><strong data-djibr-monitoreo-title>Reporte DJIBR</strong></div>
                    <div class="djibr-monitoreo-host__actions">
                        <button type="button" data-djibr-monitoreo-back>Volver</button>
                        <a href="#" target="_blank" rel="noopener noreferrer" data-djibr-monitoreo-pdf>Generar PDF</a>
                    </div>
                </div>
                <div class="djibr-monitoreo-host__cargando" data-djibr-report-loading hidden role="status" aria-live="polite">Cargando reporte seleccionado…</div>
                <iframe title="Contenido de Reportes DJIBR" data-djibr-monitoreo-frame referrerpolicy="same-origin" loading="eager"></iframe>
            </section>
            {{-- Patrón de exportación GIA: overlay + progreso + cancelación. --}}
            <div class="djibr-gia-report-export-overlay" data-djibr-pdf-export-overlay hidden aria-hidden="true">
                <div class="djibr-gia-report-export-overlay__backdrop"></div>
                <section class="djibr-gia-report-export-overlay__panel" role="dialog" aria-modal="true" aria-labelledby="djibrPdfExportTitle">
                    <div class="djibr-gia-report-export-overlay__spinner" aria-hidden="true"></div>
                    <div class="djibr-gia-report-export-overlay__context">DJIBR · PDF</div>
                    <h2 id="djibrPdfExportTitle">Generando reporte</h2>
                    <p class="djibr-gia-report-export-overlay__status" data-djibr-pdf-export-status>Preparando archivo PDF...</p>
                    <p class="djibr-gia-report-export-overlay__progress" data-djibr-pdf-export-progress>Procesando descarga...</p>
                    <p class="djibr-gia-report-export-overlay__message">La descarga se iniciará automáticamente cuando el documento esté listo.</p>
                    <p class="djibr-gia-report-export-overlay__helper">No cierre esta ventana ni actualice la página.</p>
                    <button type="button" class="djibr-gia-report-export-overlay__cancel" data-djibr-pdf-export-cancel>Cancelar</button>
                </section>
            </div>
        </section>
    </div>
@else
    <div class="djibr-card" data-testid="panel-card"></div>

    <x-djibr.info-block :panel="$panel"/>
    <x-djibr.estado-chart :panel="$panel"/>

    <div class="djibr-logo" data-testid="entidad-logo">
        <img src="{{ $panel->entidad->logoSrc() }}" alt="Logo de {{ $panel->entidad->nombre }}">
    </div>
    <x-djibr.menu-icons :total="$panel->totalRegistros"/>

    <div class="djibr-reportes" data-testid="reportes-label">Reportes<br>Cuantitativo<br>&amp; Cualitativo</div>

    @if (collect($panel->bloques)->every(fn ($b) => $b->sinCarga))
        <div class="djibr-sin-reportes" data-testid="panel-sin-reportes">
            <p class="djibr-sin-reportes__texto">Aún no hay reportes cargados</p>
            @if ($panel->puede->operar)
                <a class="djibr-boton djibr-boton--primario" href="{{ url('/data') }}" data-testid="panel-ir-a-data">Ir a Data</a>
            @endif
        </div>
    @endif

    <div class="djibr-bloques" data-testid="bloques">
        <div class="djibr-bloques__interior" @if ($panel->zoomBloques()) data-zoom="{{ $panel->zoomBloques() }}" @endif>
            @foreach ($panel->bloques as $i => $bloque)
                <x-djibr.year-block :bloque="$bloque" :indice="$i"/>
            @endforeach
        </div>
    </div>
@endif
@endsection
