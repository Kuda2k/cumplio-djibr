{{-- F41D V6: navegación transversal canónica de las cuatro secciones DJI. --}}
<div class="dji-data-nav" data-testid="dji-data-nav">
    <div class="dji-data-toolbar">
        <nav class="dji-anios" aria-label="Años disponibles">
            @foreach ($navAnios as $a)
                <a class="dji-anios__tab @if ((string) $a === (string) $navAnio) dji-anios__tab--activo @endif"
                   href="{{ $navTab === 'oyuo' ? route('data.oyuo', ['anio' => $a], false) : route('data', ['anio' => $a, 'tab' => $navTab], false) }}"
                   data-testid="data-anio-{{ $a }}"
                   @if ((string) $a === (string) $navAnio) aria-current="page" @endif>{{ $a }}</a>
            @endforeach
        </nav>
        <a class="dji-volver" href="{{ route('panel', ['anio' => $navAnio], false) }}" data-testid="volver-panel">Regresar</a>
    </div>
    <nav class="dji-subtabs" aria-label="Secciones de data">
        @foreach (['cargas' => 'Reportes de Cumplimiento CGR', 'acumulada' => 'Data acumulada', 'feriados' => 'Feriados', 'oyuo' => 'Sujetos obligados + OyUO'] as $clave => $nombre)
            <a class="dji-subtabs__tab @if ($clave === $navTab) dji-subtabs__tab--activo @endif"
               href="{{ $clave === 'oyuo' ? route('data.oyuo', ['anio' => $navAnio], false) : route('data', ['anio' => $navAnio, 'tab' => $clave], false) }}"
               data-testid="data-tab-{{ $clave }}"
               @if ($clave === $navTab) aria-current="page" @endif>{{ $nombre }}</a>
        @endforeach
    </nav>
</div>
