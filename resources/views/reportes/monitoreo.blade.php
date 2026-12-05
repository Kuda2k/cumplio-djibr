@extends('reportes.layout-pdf')

@section('contenido')
    {{-- El encabezado documental se mantiene en el PDF; en la vista web se muestra aquí. --}}
    <section class="monitoreo-web-cabecera">
        <h1>{{ $titulo }}</h1>
        @if ($tipo === \App\Djibr\Reportes\ReporteTipo::INICIO_MONITOREO)
            <h2>(Pregunta 13 - Evaluación de la Implementación del Sistema de Control Interno (ISCI) del Ministerio de la Producción)</h2>
        @endif
    </section>

    {{-- Identificación institucional, visible exclusivamente en la impresión PDF. --}}
    <p class="monitoreo-solo-pdf monitoreo-entidad-fuente" aria-label="Entidad del reporte"><strong>:: Entidad:</strong> {{ $entidad }}</p>

    <div class="pdf-cuadros-espacio"></div>

    <div class="pdf-cuadros">
        @foreach ($cuadros as $indice => $cuadro)
            <section class="pdf-cuadro pdf-cuadro--{{ ['universo','plazo','pendientes'][$indice] }}">
                <div class="pdf-cuadro__titulo">
                    @if ($indice === 0)
                        <span>Cuadro 1: Universo</span><span>Obligados Registrados para DJIBR {{ $anio }}</span>
                    @elseif ($indice === 1)
                        <span>Cuadro 2: Presentación DJIBR</span><span>Dentro del plazo</span>
                    @else
                        <span>Cuadro 3: Presentación DJIBR</span><span>No Presentaron y Presentación tardía</span>
                    @endif
                </div>
                <table class="pdf-tabla pdf-tabla--cuadro">
                    <thead><tr><th>Estado DJIBR</th><th>Total</th></tr></thead>
                    <tbody>
                        @foreach ($cuadro['filas'] as $fila)
                            @php
                                $estadoCuadro = mb_convert_case(mb_strtolower($fila['estado']), MB_CASE_TITLE, 'UTF-8');
                                $estadoCuadro = str_replace('Cgr', 'CGR', $estadoCuadro);
                            @endphp
                            <tr><td>{{ $estadoCuadro }}</td><td>{{ $fila['n'] }}</td></tr>
                        @endforeach
                        <tr class="pdf-tabla__total"><td>Total</td><td>{{ $cuadro['total'] }}</td></tr>
                    </tbody>
                </table>
            </section>
        @endforeach
    </div>

    <section class="pdf-leyenda">
        <h3 class="pdf-leyenda__titulo">::Leyenda:</h3>
        <p><strong>Presentado:</strong> DJIBR presentadas dentro del plazo establecido en el Reglamento de la Ley N° 31227, incluyendo las subsanadas dentro del plazo otorgado.</p>
        <p><strong>Presentación Tardía:</strong> DJIBR presentadas fuera del plazo establecido en el Reglamento de la Ley N° 31227.</p>
        <p><strong>Observado:</strong> DJIBR que han sido observadas en la verificación y que se encuentran dentro del plazo otorgado para su subsanación.</p>
        <p><strong>Enviado por presentar CGR:</strong> DJIBR que aún se encuentran pendientes de remisión física a la CGR o aún no han sido verificadas.</p>
        <p><strong>No Presentado:</strong> DJIBR estado pendiente, incluye DJIBR observadas y que habiendo transcurrido el plazo de subsanación no han sido subsanadas, así como las que no se han generado en el sistema.</p>
    </section>

    <div class="pdf-evaluacion-resumen">
    @if ($isci)
        <section class="pdf-isci">
            <h3 class="pdf-seccion">Evaluación Implementación del Sistema de Control Interno</h3>
            <p><strong>13. ¿La máxima autoridad administrativa de la entidad registró a los sujetos obligados de la entidad a presentar la Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR) en el Sistema de Declaraciones Juradas para la Gestión de Conflicto de Intereses (SIDJI)?</strong></p>
            <h4>Criterio General</h4>
            <p>1. Documento acredita que la entidad registró en el Sistema de Declaraciones Juradas para la Gestión de Conflicto de Intereses, a todos los funcionarios y servidores obligados (DJIBR).</p>
            <h4>Criterios Específicos</h4>
            <p>1. Documento indica lista enumerada &gt;80% de los funcionario y servidores que cumplieron con la presentación de su DJIBR en el plazo normado.</p>
            <p>2. Documento indica lista enumerada &gt;50% &lt;=80% de los funcionario y servidores que cumplieron con la presentación de su DJIBR en el plazo normado.</p>
            <p>Sujetos obligados con DJIBR de Inicio registrada en {{ $anio }}: {{ $isci['registros'] }}. Presentación dentro del plazo: {{ $isci['pct'] }}.</p>
            <p class="pdf-isci__resultado">Resultado: {{ $isci['resultado'] }}</p>
        </section>
    @endif

    <div class="pdf-resumen-visual">
    <section class="pdf-consolidado" aria-label="Resultados consolidados de presentación DJIBR">
        <h3 class="pdf-consolidado__titulo">Cuadro 4: Resultados consolidados de presentación DJIBR</h3>
        <table class="pdf-tabla pdf-tabla--consolidado">
            <thead><tr><th>Presentación DJIBR</th><th>Total</th><th>%</th></tr></thead>
            <tbody>
                @foreach ($presentacion as $fila)
                    <tr class="{{ $loop->last ? 'pdf-tabla__total' : '' }}">
                        <td>{{ $fila['etiqueta'] }}</td>
                        <td>{{ $fila['n'] }}</td>
                        <td>
                            @if (!$loop->last && is_numeric(str_replace(',', '.', (string) $fila['pct'])))
                                <div class="pdf-consolidado__porcentaje">
                                    <span class="pdf-consolidado__barra {{ $loop->first ? 'pdf-consolidado__barra--plazo' : 'pdf-consolidado__barra--fuera' }}" style="width:{{ min(100, max(0, (float) str_replace(',', '.', (string) $fila['pct']))) }}%"></span>
                                    <span class="pdf-consolidado__valor">{{ $fila['pct'] }}%</span>
                                </div>
                            @else
                                {{ $fila['pct'] }}{{ $fila['pct'] === '—' ? '' : '%' }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
        <div class="pdf-aro">
            <div class="pdf-aro__titulo">Cumplimiento %<br>DJIBR {{ $op->value === 'INICIO' ? 'Inicio' : ($op->value === 'PERIODICA' ? 'Periódica' : 'Cese') }}</div>
            <x-djibr.gauge :pct="$indicador->pct" :valor="$indicador->gauge" :op="$op"/>
        </div>
    </div>
    </div>
    <section class="pdf-indicadores">
        <div class="pdf-tendencia">
            <h3>Gráfico N° 1: Tendencia presentación de DJIBR {{ $anio }} - {{ ucfirst(mb_strtolower($op->value)) }}</h3>
            <div class="pdf-tendencia__leyenda">
                <span class="pdf-tendencia__muestra pdf-tendencia__muestra--presentado">Presentado en plazo</span>
                <span class="pdf-tendencia__muestra pdf-tendencia__muestra--tardia">Presentación tardía</span>
                <span class="pdf-tendencia__muestra pdf-tendencia__muestra--programado">Programado</span>
            </div>
            @php
                $maxMes = max(1, ...$mensual['programado'], ...$mensual['presentado'], ...$mensual['tardia']);
                $meses = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Set','Oct','Nov','Dic'];
                $puntos = [];
                foreach ($mensual['programado'] as $i => $valor) {
                    $x = 48 + $i * 59;
                    $y = 170 - (float) $valor * 130 / $maxMes;
                    $puntos[] = $x.','.$y;
                }
            @endphp
            <svg class="pdf-tendencia__svg" viewBox="0 0 758 205" role="img" aria-label="Tendencia mensual enero a diciembre">
                <defs>
                    <linearGradient id="djibr-barra-verde-v5" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#087c3e"/><stop offset=".44" stop-color="#1ccc6a"/><stop offset="1" stop-color="#079c4b"/></linearGradient>
                    <linearGradient id="djibr-barra-ambar-v5" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#bd6400"/><stop offset=".48" stop-color="#ffb139"/><stop offset="1" stop-color="#d97c00"/></linearGradient>
                    <linearGradient id="djibr-rombo-v5" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#b1dfff"/><stop offset=".36" stop-color="#288fe2"/><stop offset="1" stop-color="#0758a5"/></linearGradient>
                    <filter id="djibr-linea-sombra-v5" x="-10%" y="-35%" width="120%" height="170%"><feDropShadow dx="0" dy="1" stdDeviation=".85" flood-color="#225f98" flood-opacity=".23"/></filter>
                </defs>
                {{-- Separadores mensuales verticales, sin cuadrícula horizontal. --}}
                @foreach ($meses as $i => $mes)
                    @php $separadorX = 18 + $i * 59; @endphp
                    <line x1="{{ $separadorX }}" y1="23" x2="{{ $separadorX }}" y2="170" stroke="#cbd5df" stroke-width="1" stroke-dasharray="3 5" />
                @endforeach
                <line x1="13" y1="170.5" x2="698" y2="170.5" stroke="#a9b5c1" stroke-width="1.4" />
                @foreach ($meses as $i => $mes)
                    @php
                        $x=48+$i*59;
                        $hP=$mensual['presentado'][$i]*130/$maxMes;
                        $hT=$mensual['tardia'][$i]*130/$maxMes;
                    @endphp
                    <rect x="{{ $x-19 }}" y="{{ 170-$hP }}" width="15" height="{{ $hP }}" rx="1.6" fill="url(#djibr-barra-verde-v5)" />
                    <rect x="{{ $x-2 }}" y="{{ 170-$hT }}" width="15" height="{{ $hT }}" rx="1.6" fill="url(#djibr-barra-ambar-v5)" />
                    <text x="{{ $x-11.5 }}" y="{{ 165-$hP }}" text-anchor="middle" class="pdf-tendencia__numero">{{ $mensual['presentado'][$i] }}</text>
                    <text x="{{ $x+5.5 }}" y="{{ 165-$hT }}" text-anchor="middle" class="pdf-tendencia__numero">{{ $mensual['tardia'][$i] }}</text>
                    <text x="{{ $x }}" y="191" text-anchor="middle" class="pdf-tendencia__mes">{{ $mes }}</text>
                @endforeach
                <polyline points="{{ implode(' ', $puntos) }}" fill="none" stroke="#1379d0" stroke-width="1.45" stroke-linejoin="round" stroke-linecap="round" filter="url(#djibr-linea-sombra-v5)" />
                @foreach ($mensual['programado'] as $i => $valor)
                    @php $x=48+$i*59; $y=170-$valor*130/$maxMes; @endphp
                    <polygon points="{{ $x }},{{ $y-4 }} {{ $x+4 }},{{ $y }} {{ $x }},{{ $y+4 }} {{ $x-4 }},{{ $y }}" fill="url(#djibr-rombo-v5)" stroke="#0a5d9f" stroke-width=".65" />
                    <text x="{{ $x }}" y="{{ $y-7 }}" text-anchor="middle" class="pdf-tendencia__numero">{{ $valor }}</text>
                @endforeach
            </svg>
        </div>
    </section>

    {{-- Fecha de corte de la carga vigente del año; no es la fecha de generación. --}}
    <p class="monitoreo-solo-pdf monitoreo-fuente-documental"><strong>Fuente:</strong> Sistemas de Declaraciones Juradas para la Gestión de Conflicto de Intereses al {{ strtok(trim((string) $corte), ' ') }}</p>
@endsection
