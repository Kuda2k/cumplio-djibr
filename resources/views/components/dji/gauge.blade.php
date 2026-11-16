@if ($premium)
@php
    // Render SVG autónomo: idéntico para vista HTML y Gotenberg PDF, sin JavaScript.
    // El avance proviene del indicador de ReporteService; no se recalcula aquí.
    static $secuenciaDjiGauge = 0;
    $secuenciaDjiGauge++;
    $identificadorDji = 'dji-moni-gauge-'.$secuenciaDjiGauge;
    $progresoDji = $pct === null ? 0.0 : max(0.0, min(100.0, $pct));
    // Igual que Dashboard 01: obtener el radio REAL del primer path de GaugeSegmentos.
    // No asumir r=25: el desplazamiento entre ambos radios permite ver la base debajo.
    $radioDji = 25.0;
    $primerTrazoDji = (string) ($segmentos[0]['d'] ?? '');
    if (preg_match('/^[\s]*[Mm][\s,]*([-+]?(?:\d*\.)?\d+(?:[eE][-+]?\d+)?)[\s,]+([-+]?(?:\d*\.)?\d+(?:[eE][-+]?\d+)?)/', $primerTrazoDji, $coordenadasDji)) {
        $radioDetectadoDji = hypot((float)$coordenadasDji[1] - 32.0, (float)$coordenadasDji[2] - 32.0);
        if (is_finite($radioDetectadoDji) && $radioDetectadoDji >= 19.0 && $radioDetectadoDji <= 28.0) {
            $radioDji = $radioDetectadoDji;
        }
    }
    $longitudDji = 2 * pi() * $radioDji;
    $avanceDji = $longitudDji * $progresoDji / 100;
    // Paleta y grosor equivalentes al arco visual aprobado de Dashboard 01.
    // El anillo activo debe recubrir los segmentos de fondo; no cambia el valor calculado.
    [$oscuroDji, $medioDji, $claroDji] = match ($tema) {
        'inicio' => ['#0a5c9c','#087bc7','#6bbce9'],
        'periodica' => ['#b35b08','#ed7806','#ffcb6f'],
        'cese' => ['#911c23','#c82227','#f3897d'],
        default => ['#087a3d','#15a04b','#78d595'],
    };
    $grosorAvanceDji = max(5.5, min(9.0, $grosor + 1.15));
@endphp
<svg class="dji-gauge__svg dji-gauge__svg--premium" viewBox="0 0 64 64" width="64" height="64" role="img" aria-label="Indicador {{ $etiqueta }}">
  <defs>
    <linearGradient id="{{ $identificadorDji }}-fill" x1=".15" y1="0" x2=".85" y2="1">
      <stop offset="0" stop-color="{{ $claroDji }}"/>
      <stop offset=".24" stop-color="{{ $medioDji }}"/>
      <stop offset=".66" stop-color="{{ $oscuroDji }}"/>
      <stop offset="1" stop-color="{{ $medioDji }}"/>
    </linearGradient>
    <linearGradient id="{{ $identificadorDji }}-sheen" x1="0" y1="0" x2=".12" y2="1">
      <stop offset="0" stop-color="#ffffff" stop-opacity=".55"/>
      <stop offset=".35" stop-color="#ffffff" stop-opacity=".10"/>
      <stop offset="1" stop-color="#ffffff" stop-opacity="0"/>
    </linearGradient>
    <filter id="{{ $identificadorDji }}-relief" x="-35%" y="-35%" width="170%" height="170%">
      <feDropShadow dx=".2" dy=".45" stdDeviation=".5" flood-color="#103c56" flood-opacity=".30"/>
    </filter>
  </defs>
  {{-- Base visual EXACTA del Dashboard 01: los mismos tres trazos que la rama no-premium.
       Se omiten solamente los dos halos centrales (r=19 y r=18) que el JS del
       Dashboard 01 elimina antes de superponer el arco. No cambia tamaño ni pct. --}}
  @foreach ($segmentos as $segmento)
    @php
      $colorBase = \App\Dji\Panel\GaugeSegmentos::colorVacio(($segmento['indice'] + 0.5) * (360 / \App\Dji\Panel\GaugeSegmentos::SEGMENTOS));
    @endphp
    <path d="{{ $segmento['d'] }}" fill="none" stroke="{{ $colorBase }}" stroke-opacity=".60" stroke-width="{{ $grosor }}" />
    @if ($segmento['lleno'])
      <path d="{{ $segmento['d'] }}" fill="none" stroke="{{ $segmento['color'] }}" stroke-opacity=".78" stroke-width="{{ $grosor }}" />
    @endif
    <path d="{{ $segmento['d'] }}" fill="none" stroke="#ffffff" stroke-opacity=".48" stroke-width="1.5" transform="translate(0 -1.4)" pointer-events="none" />
  @endforeach
  {{-- El arco se dibuja SOBRE la base y es 1.15 unidades más ancho (límite 9).
       Exactamente la misma regla visual de Dashboard 01; sin modificar el SVG exterior. --}}
  @if ($pct !== null && $progresoDji > 0)
    <g data-dji-solid-progress="{{ $tema }}" pointer-events="none">
      {{-- Capa de cobertura opaca sobre el radio real: elimina los colores inferiores
           visibles por aliasing en HTML/PDF; no altera la proporción ni el valor. --}}
      <circle cx="32" cy="32" r="{{ $radioDji }}" fill="none" stroke="{{ $medioDji }}" stroke-width="{{ $grosorAvanceDji + 0.25 }}" stroke-dasharray="{{ round($avanceDji,4) }} {{ round($longitudDji,4) }}" stroke-linecap="butt" transform="rotate(-90 32 32)" />
      <circle cx="32" cy="32" r="{{ $radioDji }}" fill="none" stroke="url(#{{ $identificadorDji }}-fill)" stroke-width="{{ $grosorAvanceDji }}" stroke-dasharray="{{ round($avanceDji,4) }} {{ round($longitudDji,4) }}" stroke-linecap="butt" transform="rotate(-90 32 32)" filter="url(#{{ $identificadorDji }}-relief)" />
      <circle cx="32" cy="32" r="{{ $radioDji }}" fill="none" stroke="url(#{{ $identificadorDji }}-sheen)" stroke-width="{{ $grosorAvanceDji * .23 }}" stroke-dasharray="{{ round($avanceDji,4) }} {{ round($longitudDji,4) }}" stroke-linecap="butt" transform="rotate(-90 32 32)" />
      @for ($i=1; $i<16; $i++)
        @if ($i * 100 / 16 < $progresoDji - .08)
          @php
            $anguloDji = -pi()/2 + 2*pi()*$i/16;
            $dentroDji = $radioDji - $grosorAvanceDji/2 + .25;
            $fueraDji = $radioDji + $grosorAvanceDji/2 - .25;
          @endphp
          <line x1="{{ 32 + $dentroDji*cos($anguloDji) }}" y1="{{ 32 + $dentroDji*sin($anguloDji) }}" x2="{{ 32 + $fueraDji*cos($anguloDji) }}" y2="{{ 32 + $fueraDji*sin($anguloDji) }}" stroke="#f2faff" stroke-opacity=".48" stroke-width=".36" stroke-linecap="round" />
        @endif
      @endfor
    </g>
  @endif
  <text class="dji-gauge__num dji-gauge__num--{{ $tema }}" x="32" y="32" text-anchor="middle" dominant-baseline="central">{{ $etiqueta }}</text>
</svg>
@else
<svg class="dji-gauge__svg" viewBox="0 0 64 64" width="64" height="64" role="img" aria-label="Indicador {{ $etiqueta }}">
    {{-- La escala original se conserva: rojo a verde. No cambia ningun valor calculado. --}}
    @foreach ($segmentos as $segmento)
        @php
            $colorBase = \App\Dji\Panel\GaugeSegmentos::colorVacio(($segmento['indice'] + 0.5) * (360 / \App\Dji\Panel\GaugeSegmentos::SEGMENTOS));
        @endphp
        <path d="{{ $segmento['d'] }}" fill="none" stroke="{{ $colorBase }}" stroke-opacity=".60" stroke-width="{{ $grosor }}" />
        @if ($segmento['lleno'])
            <path d="{{ $segmento['d'] }}" fill="none" stroke="{{ $segmento['color'] }}" stroke-opacity=".78" stroke-width="{{ $grosor }}" />
        @endif
        <path d="{{ $segmento['d'] }}" fill="none" stroke="#ffffff" stroke-opacity=".48" stroke-width="1.5" transform="translate(0 -1.4)" pointer-events="none" />
    @endforeach
    <circle cx="32" cy="32" r="19" fill="#ffffff" fill-opacity=".37" />
    <circle cx="32" cy="32" r="18" fill="none" stroke="#ffffff" stroke-opacity=".48" stroke-width="1" />
    <text class="dji-gauge__num dji-gauge__num--{{ $tema }}" x="32" y="32" text-anchor="middle" dominant-baseline="central">{{ $etiqueta }}</text>
</svg>

@endif
