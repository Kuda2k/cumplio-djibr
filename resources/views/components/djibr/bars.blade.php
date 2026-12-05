<svg class="djibr-barras" viewBox="637 97 621 213" width="621" height="213" role="img" aria-label="DJIBR por estado">
    <defs>
        <linearGradient id="djibr-barra-verde" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#7ee0a5"/><stop offset=".5" stop-color="#1ece6d"/><stop offset="1" stop-color="#0c8f45"/></linearGradient>
        <linearGradient id="djibr-barra-naranja" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f5b27a"/><stop offset=".5" stop-color="#d96b15"/><stop offset="1" stop-color="#9a4708"/></linearGradient>
        <linearGradient id="djibr-barra-rojo" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#cc3333"/><stop offset=".5" stop-color="#7d0000"/><stop offset="1" stop-color="#4a0000"/></linearGradient>
    </defs>

    <line class="djibr-barras__eje" x1="775.5" y1="170" x2="775.5" y2="277"/>
    @foreach ([202.5, 240.5, 277.5] as $y)
        <line class="djibr-barras__separador" x1="776" y1="{{ $y }}" x2="890" y2="{{ $y }}"/>
    @endforeach

    @foreach ($filas as $fila)
        @php($lineas = count($fila['rotulo']))
        @foreach ($fila['rotulo'] as $i => $linea)
            {{-- Las líneas siguientes a la primera se centran bajo ella (como en el PNG). --}}
            <text class="djibr-barras__rotulo" x="{{ $i === 0 ? 764 : 721 }}" y="{{ $fila['centro'] + ($lineas > 1 ? ($i === 0 ? -7.5 : 7.5) : 0) }}" text-anchor="{{ $i === 0 ? 'end' : 'middle' }}" dominant-baseline="central">{{ $linea }}</text>
        @endforeach

        <g data-testid="estado-bar-{{ $fila['estado'] }}">
            <rect x="776" y="{{ $fila['centro'] - 7 }}" width="{{ $fila['largo'] }}" height="14" fill="url(#djibr-barra-{{ $fila['color'] }})"/>
            @if ($fila['largo'] > 0)
                <rect class="djibr-barras__tapa djibr-barras__tapa--{{ $fila['color'] }}" x="{{ 776 + max($fila['largo'] - 3, 0) }}" y="{{ $fila['centro'] - 7 }}" width="{{ min(3, $fila['largo']) }}" height="14"/>
            @endif
        </g>
        <text class="djibr-barras__valor" x="{{ 776 + $fila['largo'] + 8 }}" y="{{ $fila['centro'] }}" dominant-baseline="central">{{ $fila['n'] }}</text>
    @endforeach
</svg>
