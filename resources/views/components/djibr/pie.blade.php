<svg class="djibr-pie" data-testid="estado-pie" viewBox="0 0 161 161" width="161" height="161" role="img" aria-label="DJIBR por estado, en porcentaje">
    <defs>
        <filter id="djibr-pie-sombra" x="-10%" y="-10%" width="120%" height="125%"><feDropShadow dx="0" dy="3" stdDeviation="1.5" flood-color="#000" flood-opacity=".3"/></filter>
    </defs>

    @if ($porciones === [])
        <circle cx="80.5" cy="80.5" r="80" fill="#9aa3ab" filter="url(#djibr-pie-sombra)"/>
    @else
        <g filter="url(#djibr-pie-sombra)">
            @foreach ($porciones as $p)
                @if ($p['completa'])
                    <circle cx="80.5" cy="80.5" r="80" fill="{{ $p['color'] }}" stroke="#fff" stroke-width="1"/>
                    <circle cx="80.5" cy="80.5" r="78.5" fill="none" stroke="{{ $p['borde'] }}" stroke-width="3"/>
                @else
                    <path d="{{ $p['d'] }}" fill="{{ $p['color'] }}" stroke="#fff" stroke-width="1" stroke-linejoin="round"/>
                    <path d="{{ $p['dBorde'] }}" fill="none" stroke="{{ $p['borde'] }}" stroke-width="3"/>
                @endif
            @endforeach
        </g>

        @foreach ($porciones as $p)
            @if ($p['etiqueta'])
                <text class="djibr-pie__etiqueta" x="{{ $p['etiqueta']['x'] }}" y="{{ $p['etiqueta']['y'] }}" text-anchor="middle" dominant-baseline="central">{{ $p['etiqueta']['texto'] }}</text>
            @endif
        @endforeach
    @endif
</svg>

@if ($modo === 'pdf' && $porciones !== [])
    <ul class="djibr-pie-leyenda" data-testid="pie-leyenda">
        @foreach ($porciones as $p)
            <li class="djibr-pie-leyenda__item"><span class="djibr-pie-leyenda__cuadro djibr-pie-leyenda__cuadro--{{ $p['estado'] }}"></span>{{ $p['nombre'] }} · {{ $p['n'] }} · {{ $p['pct'] }} %</li>
        @endforeach
    </ul>
@endif
