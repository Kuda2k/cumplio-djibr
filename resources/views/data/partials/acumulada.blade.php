@php
    $a = $data->acumulada;
    $meses = \App\Djibr\Support\FechaEs::MESES;
    $params = ['anio' => $data->anio, 'tab' => 'acumulada'];
    if ($a->q !== '') $params['q'] = $a->q;
    if ($a->aniosSeleccionados) $params['anios'] = $a->aniosSeleccionados;
    if ($a->mesInicio) $params['mes_inicio'] = $a->mesInicio;
    if ($a->mesCese) $params['mes_cese'] = $a->mesCese;
    if ($a->mesPresentacion) $params['mes_presentacion'] = $a->mesPresentacion;
    if ($a->oportunidades) $params['ops'] = $a->oportunidades;
    if ($a->estadosSeleccionados) $params['estados'] = $a->estadosSeleccionados;
    $maxAnual = max([1, ...array_values($a->totalesAnuales)]);
@endphp
<form class="djibr-acum-filtros" method="GET" action="{{ route('data', [], false) }}" data-testid="filtros-acumulada">
    <input type="hidden" name="anio" value="{{ $data->anio }}">
    <input type="hidden" name="tab" value="acumulada">
    <div class="djibr-acum-buscar">
        <label for="djibr-busqueda-nombre">Buscar</label>
        <input id="djibr-busqueda-nombre" type="search" name="q" value="{{ $a->q }}" placeholder="Nombre, apellidos o DNI" data-testid="filtro-q">
        <button type="submit" class="djibr-boton djibr-boton--primario djibr-buscar-submit">Buscar</button>
        <a class="djibr-boton djibr-limpiar-total" href="{{ route('data', ['anio' => $data->anio, 'tab' => 'acumulada'], false) }}">Limpiar: Búsqueda y filtros</a>
    </div>
    <div class="djibr-acum-linea">
        <fieldset class="djibr-acum-grupo"><legend>Años</legend>
            @foreach ($a->anios as $anio)
                <label class="djibr-chip"><input type="checkbox" name="anios[]" value="{{ $anio }}" @checked(in_array($anio, $a->aniosSeleccionados, true))><span>{{ $anio }}</span></label>
            @endforeach
        </fieldset>
        <fieldset class="djibr-acum-grupo djibr-acum-grupo--meses"><legend>Mes inicio</legend>
            @foreach ($meses as $numero => $nombre)
                <label class="djibr-chip" for="djibr-filtro-inicio-{{ $numero }}"><input id="djibr-filtro-inicio-{{ $numero }}" type="checkbox" name="mes_inicio[]" value="{{ $numero }}" @checked(in_array($numero, $a->mesInicio, true))><span>{{ mb_substr($nombre, 0, 3) }}</span></label>
            @endforeach
        </fieldset>
        <fieldset class="djibr-acum-grupo djibr-acum-grupo--meses"><legend>Mes cese</legend>
            @foreach ($meses as $numero => $nombre)
                <label class="djibr-chip" for="djibr-filtro-cese-{{ $numero }}"><input id="djibr-filtro-cese-{{ $numero }}" type="checkbox" name="mes_cese[]" value="{{ $numero }}" @checked(in_array($numero, $a->mesCese, true))><span>{{ mb_substr($nombre, 0, 3) }}</span></label>
            @endforeach
        </fieldset>
        <fieldset class="djibr-acum-grupo djibr-acum-grupo--meses"><legend>Mes presentación</legend>
            @foreach ($meses as $numero => $nombre)
                <label class="djibr-chip" for="djibr-filtro-presentacion-{{ $numero }}"><input id="djibr-filtro-presentacion-{{ $numero }}" type="checkbox" name="mes_presentacion[]" value="{{ $numero }}" @checked(in_array($numero, $a->mesPresentacion, true))><span>{{ mb_substr($nombre, 0, 3) }}</span></label>
            @endforeach
        </fieldset>
        <div class="djibr-acum-filtros-derecha">
        <fieldset class="djibr-acum-grupo"><legend>Oportunidad</legend>
            @foreach (\App\Djibr\Calc\Oportunidad::cases() as $op)
                <label class="djibr-chip"><input type="checkbox" name="ops[]" value="{{ $op->value }}" @checked(in_array($op->value, $a->oportunidades, true))><span>{{ $op->rotulo() }}</span></label>
            @endforeach
        </fieldset>
        <fieldset class="djibr-acum-grupo djibr-acum-grupo--estados"><legend>Estado DJIBR</legend>
            @foreach (['PRESENTADO' => 'Presentado', 'PRESENTACION TARDIA' => 'Presentación tardía', 'NO PRESENTADO' => 'No presentado'] as $estado => $rotulo)
                <label class="djibr-chip djibr-chip--estado"><input type="checkbox" name="estados[]" value="{{ $estado }}" @checked(in_array($estado, $a->estadosSeleccionados, true))><span>{{ $rotulo }}</span></label>
            @endforeach
        </fieldset>
        </div>
    </div>
<section class="djibr-acum-resumen" aria-label="Resumen de registros acumulados">
    <div class="djibr-acum-total"><span>Registros acumulados</span><strong data-testid="acumulada-total">{{ number_format($a->totalFiltrado, 0, ',', ',') }}</strong>
        <small>Los datos coinciden con los filtros</small></div>
    <div class="djibr-acum-barras" role="img" aria-label="G1: Registros de las cargas vigentes por año, aplicando los filtros seleccionados"><strong class="djibr-acum-barras__titulo">G1: Registros por años</strong><div class="djibr-acum-barras__columnas">
        @foreach ($a->totalesAnuales as $anio => $total)
            @php
                $alturaBarra = (int) max(0, min(38, round(38 * $total / $maxAnual)));
            @endphp
            <div class="djibr-acum-barra"><span>{{ $total }}</span>
                <svg class="djibr-acum-barra-svg" width="19" height="38" viewBox="0 0 19 38" aria-hidden="true" focusable="false">
                    <rect class="djibr-acum-barra-svg__pista" x="0" y="0" width="19" height="38"/>
                    <rect class="djibr-acum-barra-svg__valor" x="0" y="{{ 38 - $alturaBarra }}" width="19" height="{{ $alturaBarra }}"/>
                </svg>
                <span>{{ $anio }}</span>
            </div>
        @endforeach
        </div>
    </div>
    <div class="djibr-f43-habilitados" role="status" aria-label="Sujetos obligados habilitados, no incluye cesados">
        <span class="djibr-f43-habilitados__titulo">Sujetos Obligados</span>
        <strong data-testid="sujetos-habilitados-total">{{ $sujetosHabilitados === null ? '—' : number_format($sujetosHabilitados, 0, ',', ',') }}</strong>
        <span class="djibr-f43-habilitados__estado">Habilitados</span>
        <small>(No incluye cesados)</small>
    </div>
</section>
</form>

<div class="djibr-tabla-scroll">
    <table class="djibr-tabla djibr-tabla--ancha" data-testid="tabla-acumulada">
        @php
            // Orden inalterado de las 16 columnas del archivo Excel; solo se normalizan rótulos.
            $encabezados = ['ID', 'Tipo de documento', 'Número de documento', 'Nombre del declarante', 'Cargo', 'Tipo de firma', 'Oportunidad', 'Año presupuestal', 'Fecha de inicio del cargo', 'Fecha de cese del cargo', 'Fecha de presentación', 'Fecha de observación DJIBR y comunicación', 'Estados DJIBR', 'Rol', 'Días de presentación (15 d/h)', 'Tipo de cese'];
        @endphp
        <thead>
            <tr>
                @foreach ($encabezados as $columna)
                    <th scope="col">
                        @if ($columna === 'Estados DJIBR')
                            Estado<br>DJIBR
                        @else
                            {{ $columna }}
                        @endif
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($a->filas as $fila)
                <tr>
                    @foreach ($fila as $indice => $celda)
                        @php
                            $contenido = $celda === '—' ? '-' : $celda;
                            $estadoNormalizado = $indice === 12 ? strtr(mb_strtoupper(trim((string) $contenido), 'UTF-8'), ['Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U']) : '';
                            $claseEstado = match ($estadoNormalizado) {
                                'PRESENTADO' => 'djibr-dato-estado-v38--presentado',
                                'PRESENTACION TARDIA' => 'djibr-dato-estado-v38--tardia',
                                'NO PRESENTADO' => 'djibr-dato-estado-v38--no-presentado',
                                default => '',
                            };
                            $tituloEstado = match ($estadoNormalizado) {
                                'PRESENTADO' => 'Presentado',
                                'PRESENTACION TARDIA' => 'Presentación tardía',
                                'NO PRESENTADO' => 'No presentado',
                                default => $contenido,
                            };
                            $tituloCelda = ($indice === 12) ? $tituloEstado : ((in_array($indice, [3, 4, 5, 6, 13, 15], true) && $contenido !== '-') ? mb_convert_case((string) $contenido, MB_CASE_TITLE, 'UTF-8') : $contenido);
                        @endphp
                        <td>
                            @if ($indice === 12 && $claseEstado !== '')
                                <span class="djibr-dato-estado-v38 {{ $claseEstado }}">{{ $tituloEstado }}</span>
                            @else
                                {{ $tituloCelda }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="16" class="djibr-tabla__vacio">No hay registros con los filtros seleccionados.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if ($a->paginas > 1)
    <nav class="djibr-paginas" aria-label="Páginas" data-testid="acumulada-paginas"><span class="djibr-paginas__texto">25 registros por página · Página {{ $a->pagina }} de {{ $a->paginas }}</span>
        @if ($a->pagina > 1)<a href="{{ route('data', $params + ['pagina' => $a->pagina - 1], false) }}">Anterior</a>@endif
        @foreach (range(max(1, $a->pagina - 3), min($a->paginas, $a->pagina + 3)) as $n)
            <a href="{{ route('data', $params + ['pagina' => $n], false) }}" @class(['djibr-paginas__actual' => $n === $a->pagina])>{{ $n }}</a>
        @endforeach
        @if ($a->pagina < $a->paginas)<a href="{{ route('data', $params + ['pagina' => $a->pagina + 1], false) }}">Siguiente</a>@endif
    </nav>
@endif
