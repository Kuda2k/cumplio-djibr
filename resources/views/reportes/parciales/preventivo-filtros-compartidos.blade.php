    @php
        $mesesPrev = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Dic'];
        $estadosPrev = [
            'DENTRO_DEL_PLAZO' => 'Dentro del plazo',
            'PRESENTADO' => 'Presentado',
            'PRESENTACION_TARDIA' => 'Presentación tardía',
            'NO_PRESENTADO' => 'No presentado',
        ];
        $seleccionEstados = $estadoFiltro ?? [];
        $sinDniActivo = (bool) ($sinDni ?? false);
        // Filtros únicos: meses del evento y plazo según oportunidad.
        $esPanel = request()->query('panel') === '1';
        $filtrosBase = array_filter([
            'panel' => $esPanel ? 1 : null,
            'mes_cumple' => $mesCumple,
            'mes_presenta' => $mesPresenta,
            'estado_djibr' => $seleccionEstados === [] ? null : $seleccionEstados,
        ], fn ($v) => $v !== null);
        $urlConDni = request()->url().($filtrosBase === [] ? '' : '?'.http_build_query($filtrosBase));
        $urlSinDni = request()->url().'?'.http_build_query($filtrosBase + ['sin_dni' => 1]);
    @endphp
    <section class="preventivo-periodica-web-cabecera"><h1>{{ $titulo }}</h1></section>
    <div class="preventivo-filtros-panel" aria-label="Filtros del reporte preventivo">
        <div class="preventivo-filtros-grid">
            <form class="preventivo-filtros" method="get" action="{{ request()->url() }}" aria-label="Filtrar mes de fecha base">
                @if($esPanel)<input type="hidden" name="panel" value="1">@endif
                <fieldset>
                    <legend>{{ $tipo->oportunidad() === \App\Djibr\Calc\Oportunidad::PERIODICA ? 'Mes cumple año' : ($tipo->oportunidad() === \App\Djibr\Calc\Oportunidad::INICIO ? 'Mes de inicio' : 'Mes de cese') }}</legend>
                    @if ($mesPresenta !== null)<input type="hidden" name="mes_presenta" value="{{ $mesPresenta }}">@endif
                    @foreach ($seleccionEstados as $estadoSeleccionado)<input type="hidden" name="estado_djibr[]" value="{{ $estadoSeleccionado }}">@endforeach
                    @if ($sinDniActivo)<input type="hidden" name="sin_dni" value="1">@endif
                    <div class="preventivo-meses">
                        @foreach ($mesesPrev as $i => $nombreMes)
                            <button type="submit" name="mes_cumple" value="{{ $mesCumple === $i + 1 ? '' : $i + 1 }}" class="{{ $mesCumple === $i + 1 ? 'activo' : '' }}" aria-pressed="{{ $mesCumple === $i + 1 ? 'true' : 'false' }}">{{ $nombreMes }}</button>
                        @endforeach
                    </div>
                </fieldset>
            </form>
            <form class="preventivo-filtros" method="get" action="{{ request()->url() }}" aria-label="Mes debe presentar">
                @if($esPanel)<input type="hidden" name="panel" value="1">@endif
                <fieldset>
                    <legend>{{ $tipo->oportunidad() === \App\Djibr\Calc\Oportunidad::PERIODICA ? 'Mes debe presentar' : 'Mes del plazo máximo' }}</legend>
                    @if ($mesCumple !== null)<input type="hidden" name="mes_cumple" value="{{ $mesCumple }}">@endif
                    @foreach ($seleccionEstados as $estadoSeleccionado)<input type="hidden" name="estado_djibr[]" value="{{ $estadoSeleccionado }}">@endforeach
                    @if ($sinDniActivo)<input type="hidden" name="sin_dni" value="1">@endif
                    <div class="preventivo-meses">
                        @foreach ($mesesPrev as $i => $nombreMes)
                            <button type="submit" name="mes_presenta" value="{{ $mesPresenta === $i + 1 ? '' : $i + 1 }}" class="{{ $mesPresenta === $i + 1 ? 'activo' : '' }}" aria-pressed="{{ $mesPresenta === $i + 1 ? 'true' : 'false' }}">{{ $nombreMes }}</button>
                        @endforeach
                    </div>
                </fieldset>
            </form>
            <form class="preventivo-filtros preventivo-filtros-estados" method="get" action="{{ request()->url() }}" aria-label="Estado DJIBR, seleccion multiple">
                @if($esPanel)<input type="hidden" name="panel" value="1">@endif
                <fieldset>
                    <legend>Estado DJIBR</legend>
                    @if ($mesCumple !== null)<input type="hidden" name="mes_cumple" value="{{ $mesCumple }}">@endif
                    @if ($mesPresenta !== null)<input type="hidden" name="mes_presenta" value="{{ $mesPresenta }}">@endif
                    @foreach ($seleccionEstados as $estadoSeleccionado)<input type="hidden" name="estado_djibr[]" value="{{ $estadoSeleccionado }}">@endforeach
                    @if ($sinDniActivo)<input type="hidden" name="sin_dni" value="1">@endif
                    <div class="preventivo-estados-opciones">
                        @foreach ($estadosPrev as $codigo => $texto)
                            <button type="submit" name="alternar_estado" value="{{ $codigo }}" class="prev-filtro-estado prev-filtro-estado--{{ strtolower($codigo) }} {{ in_array($codigo, $seleccionEstados, true) ? 'activo' : '' }}" aria-pressed="{{ in_array($codigo, $seleccionEstados, true) ? 'true' : 'false' }}">{{ $texto }}</button>
                        @endforeach
                    </div>
                </fieldset>
            </form>
            <div class="preventivo-filtros-limpiar">
                <div class="preventivo-contador" role="status" aria-live="polite" aria-label="Registros encontrados: {{ count($filas) }}">
                    <span class="preventivo-contador__texto">Registros encontrados</span>
                    <strong class="preventivo-contador__valor">{{ count($filas) }}</strong>
                </div>
                <a class="preventivo-limpiar-premium" href="{{ request()->url().'?'.http_build_query(array_filter(['panel' => $esPanel ? 1 : null, 'sin_dni' => $sinDniActivo ? 1 : null], fn ($v) => $v !== null)) }}" aria-label="Limpiar todos los filtros">Limpiar filtros <span aria-hidden="true">×</span></a>
            </div>
        </div>
    </div>
    @if(request()->routeIs('reportes.preview'))
    <nav class="preventivo-dni-pestanas" aria-label="Modalidad de visualización de documentos">
        <a href="{{ $urlConDni }}" class="preventivo-dni-pestana {{ $sinDniActivo ? '' : 'activo' }}" aria-current="{{ $sinDniActivo ? 'false' : 'page' }}">Reporte con DNI</a>
        <a href="{{ $urlSinDni }}" class="preventivo-dni-pestana {{ $sinDniActivo ? 'activo' : '' }}" aria-current="{{ $sinDniActivo ? 'page' : 'false' }}">Reporte sin DNI</a>
    </nav>
    @endif
