@extends('reportes.layout-pdf')

@section('contenido')
    {{-- El encabezado documental se mantiene en el PDF; en la vista web se muestra aquí. --}}
    <section class="monitoreo-web-cabecera">
        <h1>{{ $titulo }}</h1>
        @if ($tipo === \App\Djibr\Reportes\ReporteTipo::INICIO_MONITOREO)
            <h2>(Pregunta 13 - Evaluación de la Implementación del Sistema de Control Interno - ISCI)</h2>
        @endif
    </section>

    {{-- Identificación institucional, visible exclusivamente en la impresión PDF. --}}
    <p class="monitoreo-solo-pdf monitoreo-entidad-fuente" aria-label="Entidad del reporte"><strong>:: Entidad:</strong> {{ $entidad }}</p>

    <div class="pdf-cuadros-espacio"></div>

    {{-- V21: presentación segregada de estados CGR, sin calcular vencimientos aún. --}}
    @php
        $filasUniverso = $cuadros[0]['filas'] ?? [];
        $conteoEstado = static function (string $busqueda) use ($filasUniverso): int {
            $resultado = 0;
            foreach ($filasUniverso as $fila) {
                $etiqueta = mb_strtoupper((string) ($fila['estado'] ?? ''), 'UTF-8');
                $etiqueta = strtr($etiqueta, ['Á'=>'A', 'É'=>'E', 'Í'=>'I', 'Ó'=>'O', 'Ú'=>'U']);
                if ($etiqueta === $busqueda) { $resultado += (int) ($fila['n'] ?? 0); }
            }
            return $resultado;
        };
        $nUniverso = (int) ($cuadros[0]['total'] ?? 0);
        $nPresentados = $conteoEstado('PRESENTADO');
        $nTardias = $conteoEstado('PRESENTACION TARDIA');
        $nNoPresentados = $conteoEstado('NO PRESENTADO');
        $nObservados = $conteoEstado('OBSERVADO');
        $nEnviados = $conteoEstado('ENVIADO POR PRESENTAR CGR');
        $nOtrosCgr = max(0, $nUniverso - $nPresentados - $nTardias - $nNoPresentados);
        $tasa = static fn (int $n): string => $nUniverso ? number_format($n * 100 / $nUniverso, 2, ',', '.') : '0,00';
        // No inventar la clasificación temporal: este dato vendrá del motor auditado.
        $pendientesPlazoCalculados = isset($clasificacionPlazos) && array_key_exists('pendiente_dentro_plazo', $clasificacionPlazos);
        $nPendientesPlazo = $pendientesPlazoCalculados ? (int) $clasificacionPlazos['pendiente_dentro_plazo'] : null;
        $resumenEstados = [
            ['clase'=>'universo','titulo'=>'Cuadro 1: Universo','detalle'=>'Sujetos obligados registrados para DJIBR '.$anio,'estado'=>'Universo CGR','n'=>$nUniverso],
            ['clase'=>'plazo','titulo'=>'Cuadro 2: Presentación dentro del plazo DJIBR','detalle'=>'','estado'=>'Presentado','n'=>$nPresentados],
            ['clase'=>'tardias','titulo'=>'Cuadro 3: Presentación tardía DJIBR','detalle'=>'','estado'=>'Presentación tardía','n'=>$nTardias],
            ['clase'=>'no-presentadas','titulo'=>'Cuadro 4: No se presentaron DJIBR','detalle'=>'Estado CGR: sin presentación','estado'=>'No presentado','n'=>$nNoPresentados],
        ];
        $resumenConsolidado = [
            ['etiqueta'=>'Dentro del plazo','n'=>$nPresentados,'barra'=>'plazo'],
            ['etiqueta'=>'Presentación tardía','n'=>$nTardias,'barra'=>'fuera'],
            ['etiqueta'=>'No presentado (CGR)','n'=>$nNoPresentados,'barra'=>'no-presentado'],
        ];
        if ($nOtrosCgr > 0) { $resumenConsolidado[] = ['etiqueta'=>'Otros estados CGR','n'=>$nOtrosCgr,'barra'=>'otros']; }
    @endphp

    {{-- V22: tarjetas de estado compactas. Se preserva la clasificación de V21 sin alterar cifras. --}}
    <div class="pdf-cuadros pdf-cuadros--cuatro pdf-cuadros--tarjetas" aria-label="Resumen de estados DJIBR">
        @foreach ($resumenEstados as $cuadro)
            <section class="pdf-cuadro pdf-tarjeta pdf-cuadro--{{ $cuadro['clase'] }}">
                <div class="pdf-cuadro__titulo pdf-tarjeta__cabecera">
                    <span>{{ $cuadro['titulo'] }}</span>
                    @if ($cuadro['detalle'])<span class="pdf-tarjeta__detalle">{{ $cuadro['detalle'] }}</span>@endif
                </div>
                <div class="pdf-tarjeta__contenido">
                    <span class="pdf-tarjeta__icono" aria-hidden="true">
                        @switch($cuadro['clase'])
                            @case('universo')
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="8" r="3"/><path d="M2.5 20v-2a5 5 0 0 1 10 0v2M11.5 20v-2a5 5 0 0 1 10 0v2"/></svg>
                                @break
                            @case('plazo')
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 2v4M16 2v4M4 9h16M8 15l3 3 5-6"/></svg>
                                @break
                            @case('tardias')
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="15" height="15" rx="2"/><path d="M7 2v4M14 2v4M3 9h15"/><circle cx="17" cy="17" r="5"/><path d="M17 14v3l2 1"/></svg>
                                @break
                            @case('no-presentadas')
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2.5h8l4 4V12M6 2.5a2 2 0 0 0-2 2v15a2 2 0 0 0 2 2h7M14 2.5v4h4M8 11h6M8 15h3"/><path d="M15.5 15.5l6 6M21.5 15.5l-6 6"/></svg>
                                @break
                        @endswitch
                    </span>
                    <div class="pdf-tarjeta__datos">
                        <span class="pdf-tarjeta__estado">{{ $cuadro['estado'] }}</span>
                        <strong class="pdf-tarjeta__numero">{{ $cuadro['n'] }}</strong>
                    </div>
                </div>
            </section>
        @endforeach
    </div>
    <div class="pdf-estados-complementarios" aria-label="Estados adicionales de la carga CGR">
        <span class="pdf-estado-mini pdf-estado-mini--observado"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 17h.01"/></svg><strong>Observado:</strong> <b class="pdf-estado-mini__valor">{{ $nObservados }}</b></span>
        <span class="pdf-estado-mini pdf-estado-mini--enviado"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg><strong>Enviado por presentar CGR:</strong> <b class="pdf-estado-mini__valor">{{ $nEnviados }}</b></span>
        <span class="pdf-estado-mini pdf-estado-mini--pendiente"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 3"/></svg><strong>Pendientes dentro del plazo:</strong> <b class="pdf-estado-mini__valor">{{ $pendientesPlazoCalculados ? $nPendientesPlazo : 'Por calcular' }}</b></span>
    </div>
    {{-- Fuente vinculada dinámicamente al corte de la carga vigente (entidad, año y oportunidad). --}}
    <p class="monitoreo-fuente-documental monitoreo-fuente-reubicada"><strong>Fuente:</strong> Sistemas de Declaraciones Juradas para la Gestión de Conflicto de Intereses al {{ strtok(trim((string) $corte), ' ') }}</p>

    <div class="pdf-evaluacion-resumen pdf-evaluacion-resumen--tres-columnas">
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
        <h3 class="pdf-consolidado__titulo">Cuadro 5: Resultados consolidados de presentación DJIBR</h3>
        <table class="pdf-tabla pdf-tabla--consolidado">
            <thead><tr><th>Presentación DJIBR</th><th>Total</th><th>%</th></tr></thead>
            <tbody>
                @foreach ($resumenConsolidado as $fila)
                    <tr>
                        <td>{{ $fila['etiqueta'] }}</td>
                        <td>{{ $fila['n'] }}</td>
                        <td><div class="pdf-consolidado__porcentaje">
                            <span class="pdf-consolidado__barra pdf-consolidado__barra--{{ $fila['barra'] }}" style="width:{{ $nUniverso ? min(100, max(0, $fila['n'] * 100 / $nUniverso)) : 0 }}%"></span>
                            <span class="pdf-consolidado__valor">{{ $tasa($fila['n']) }}%</span>
                        </div></td>
                    </tr>
                @endforeach
                <tr class="pdf-tabla__total"><td>Total registros CGR</td><td>{{ $nUniverso }}</td><td>{{ $nUniverso ? '100' : '0' }}%</td></tr>
            </tbody>
        </table>
    </section>
        <div class="pdf-aro">
            <div class="pdf-aro__titulo">Cumplimiento %<br>DJIBR {{ $op->value === 'INICIO' ? 'Inicio' : ($op->value === 'PERIODICA' ? 'Periódica' : 'Cese') }}</div>
            <x-djibr.gauge :pct="$indicador->pct" :valor="$indicador->gauge" :op="$op" :premium="true"/>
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

    {{-- Leyenda desplazada tras el gráfico mensual, sin modificar el SVG. --}}
    <section class="pdf-leyenda">
        <h3 class="pdf-leyenda__titulo">::Leyenda:</h3>
        <p><strong>Presentado:</strong> DJIBR presentadas dentro del plazo establecido en el Reglamento de la Ley N° 31227, incluyendo las subsanadas dentro del plazo otorgado.</p>
        <p><strong>Presentación Tardía:</strong> DJIBR presentadas fuera del plazo establecido en el Reglamento de la Ley N° 31227.</p>
        <p><strong>Observado:</strong> DJIBR que han sido observadas en la verificación y que se encuentran dentro del plazo otorgado para su subsanación.</p>
        <p><strong>Enviado por presentar CGR:</strong> DJIBR que aún se encuentran pendientes de remisión física a la CGR o aún no han sido verificadas.</p>
        <p><strong>No Presentado:</strong> DJIBR estado pendiente, incluye DJIBR observadas y que habiendo transcurrido el plazo de subsanación no han sido subsanadas, así como las que no se han generado en el sistema.</p>
    </section>

    {{-- Fecha de corte de la carga vigente del año; no es la fecha de generación. --}}

@endsection
