{{-- F41D V6: navegación transversal canónica de las cuatro secciones DJIBR. --}}
<div class="djibr-data-nav" data-testid="djibr-data-nav">
    <div class="djibr-data-toolbar">
        <nav class="djibr-anios" aria-label="Años disponibles">
            @foreach ($navAnios as $a)
                <a class="djibr-anios__tab @if ((string) $a === (string) $navAnio) djibr-anios__tab--activo @endif"
                   href="{{ $navTab === 'oyuo' ? route('data.oyuo', ['anio' => $a], false) : route('data', ['anio' => $a, 'tab' => $navTab], false) }}"
                   data-testid="data-anio-{{ $a }}"
                   @if ((string) $a === (string) $navAnio) aria-current="page" @endif>{{ $a }}</a>
            @endforeach
        </nav>
        <a class="djibr-volver" href="{{ route('panel', ['anio' => $navAnio], false) }}" data-testid="volver-panel">Regresar</a>
    </div>
    <nav class="djibr-subtabs" aria-label="Secciones de data">
        @foreach (['cargas' => 'Reportes de Cumplimiento CGR', 'acumulada' => 'Data acumulada', 'feriados' => 'Feriados', 'oyuo' => 'Sujetos obligados + OyUO'] as $clave => $nombre)
            <a class="djibr-subtabs__tab @if ($clave === $navTab) djibr-subtabs__tab--activo @endif"
               href="{{ $clave === 'oyuo' ? route('data.oyuo', ['anio' => $navAnio], false) : route('data', ['anio' => $navAnio, 'tab' => $clave], false) }}"
               data-testid="data-tab-{{ $clave }}"
               @if ($clave === $navTab) aria-current="page" @endif>{{ $nombre }}</a>
        @endforeach
    </nav>
</div>
