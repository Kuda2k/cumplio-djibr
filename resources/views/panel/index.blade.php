@extends('layouts.shell')

@section('contenido')
@if(session('dji.embedded', false) === true)
    <div class="dji-gia" data-dji-gia-root data-testid="dji-panel-embebido">
        @include('panel.partials.institucion', ['panel' => $panel])
        <section class="dji-gia__funcional" aria-label="Reportes DJI por año habilitado">
            <div class="dji-gia__anios" aria-label="Reportes y formularios por año" data-testid="bloques" data-years-count="{{ count($panel->bloques) }}" tabindex="0">
                @forelse($panel->bloques as $bloque)
                    <section class="dji-gia__anio" aria-label="Año habilitado {{ $bloque->anio }}">
                        <h2 class="dji-gia__anio-titulo"><a href="{{ route('data', ['anio' => $bloque->anio], false) }}" title="Abrir Data del año {{ $bloque->anio }}" aria-label="Año {{ $bloque->anio }}, {{ $bloque->total }} registros; ir a Gestión de Data">{{ $bloque->anio }} ({{ $bloque->total }})</a></h2>
                        <div class="dji-gia__anio-filas">
                            @foreach($bloque->filas as $fila)
                                @php
                                    $op = $fila->op;
                                    $djiPosiciones = collect($fila->botones)->keyBy('posicion');
                                @endphp
                                <div class="dji-gia__fila" data-oportunidad="{{ $op->slug() }}">
                                    <div class="dji-gia__oportunidad">{{ $op->pestana() }}</div>
                                    <div class="dji-gia__botones">
                                        @foreach(['izq','centro','der'] as $posicion)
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
                <iframe title="Contenido de Reportes DJI" data-dji-monitoreo-frame referrerpolicy="same-origin" loading="lazy"></iframe>
            </section>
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
