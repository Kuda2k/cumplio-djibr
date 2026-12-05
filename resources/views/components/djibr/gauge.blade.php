@if ($premium)
@php
    // Render SVG autónomo: idéntico para vista HTML y Gotenberg PDF, sin JavaScript.
    // El avance proviene del indicador de ReporteService; no se recalcula aquí.
    static $secuenciaDjibrGauge = 0;
    $secuenciaDjibrGauge++;
    $identificadorDjibr = 'djibr-moni-gauge-'.$secuenciaDjibrGauge;
    $progresoDjibr = $pct === null ? 0.0 : max(0.0, min(100.0, $pct));
    // Igual que Dashboard 01: obtener el radio REAL del primer path de GaugeSegmentos.
    // No asumir r=25: el desplazamiento entre ambos radios permite ver la base debajo.
    $radioDjibr = 25.0;
    $primerTrazoDjibr = (string) ($segmentos[0]['d'] ?? '');
    if (preg_match('/^[\s]*[Mm][\s,]*([-+]?(?:\d*\.)?\d+(?:[eE][-+]?\d+)?)[\s,]+([-+]?(?:\d*\.)?\d+(?:[eE][-+]?\d+)?)/', $primerTrazoDjibr, $coordenadasDjibr)) {
        $radioDetectadoDjibr = hypot((float)$coordenadasDjibr[1] - 32.0, (float)$coordenadasDjibr[2] - 32.0);
        if (is_finite($radioDetectadoDjibr) && $radioDetectadoDjibr >= 19.0 && $radioDetectadoDjibr <= 28.0) {
            $radioDjibr = $radioDetectadoDjibr;
        }
    }
    $longitudDjibr = 2 * pi() * $radioDjibr;
    $avanceDjibr = $longitudDjibr * $progresoDjibr / 100;
    // Paleta y grosor equivalentes al arco visual aprobado de Dashboard 01.
    // El anillo activo debe recubrir los segmentos de fondo; no cambia el valor calculado.
    [$oscuroDjibr, $medioDjibr, $claroDjibr] = match ($tema) {
        'inicio' => ['#0a5c9c','#087bc7','#6bbce9'],
        'periodica' => ['#b35b08','#ed7806','#ffcb6f'],
        'cese' => ['#911c23','#c82227','#f3897d'],
        default => ['#087a3d','#15a04b','#78d595'],
    };
    $grosorAvanceDjibr = max(5.5, min(9.0, $grosor + 1.15));
@endphp
<svg class="djibr-gauge__svg djibr-gauge__svg--premium" viewBox="0 0 64 64" width="64" height="64" role="img" aria-label="Indicador {{ $etiqueta }}">
  <defs>
    <linearGradient id="{{ $identificadorDjibr }}-fill" x1=".15" y1="0" x2=".85" y2="1">
      <stop offset="0" stop-color="{{ $claroDjibr }}"/>
      <stop offset=".24" stop-color="{{ $medioDjibr }}"/>
      <stop offset=".66" stop-color="{{ $oscuroDjibr }}"/>
      <stop offset="1" stop-color="{{ $medioDjibr }}"/>
    </linearGradient>
    <linearGradient id="{{ $identificadorDjibr }}-sheen" x1="0" y1="0" x2=".12" y2="1">
      <stop offset="0" stop-color="#ffffff" stop-opacity=".55"/>
      <stop offset=".35" stop-color="#ffffff" stop-opacity=".10"/>
      <stop offset="1" stop-color="#ffffff" stop-opacity="0"/>
    </linearGradient>
    <filter id="{{ $identificadorDjibr }}-relief" x="-35%" y="-35%" width="170%" height="170%">
      <feDropShadow dx=".2" dy=".45" stdDeviation=".5" flood-color="#103c56" flood-opacity=".30"/>
    </filter>
  </defs>
  {{-- Base visual EXACTA del Dashboard 01: los mismos tres trazos que la rama no-premium.
       Se omiten solamente los dos halos centrales (r=19 y r=18) que el JS del
       Dashboard 01 elimina antes de superponer el arco. No cambia tamaño ni pct. --}}
  @foreach ($segmentos as $segmento)
    @php
      $colorBase = \App\Djibr\Panel\GaugeSegmentos::colorVacio(($segmento['indice'] + 0.5) * (360 / \App\Djibr\Panel\GaugeSegmentos::SEGMENTOS));
    @endphp
    <path d="{{ $segmento['d'] }}" fill="none" stroke="{{ $colorBase }}" stroke-opacity=".60" stroke-width="{{ $grosor }}" />
    @if ($segmento['lleno'])
      <path d="{{ $segmento['d'] }}" fill="none" stroke="{{ $segmento['color'] }}" stroke-opacity=".78" stroke-width="{{ $grosor }}" />
    @endif
    <path d="{{ $segmento['d'] }}" fill="none" stroke="#ffffff" stroke-opacity=".48" stroke-width="1.5" transform="translate(0 -1.4)" pointer-events="none" />
  @endforeach
  {{-- El arco se dibuja SOBRE la base y es 1.15 unidades más ancho (límite 9).
       Exactamente la misma regla visual de Dashboard 01; sin modificar el SVG exterior. --}}
  @if ($pct !== null && $progresoDjibr > 0)
    <g data-djibr-solid-progress="{{ $tema }}" pointer-events="none">
      {{-- Capa de cobertura opaca sobre el radio real: elimina los colores inferiores
           visibles por aliasing en HTML/PDF; no altera la proporción ni el valor. --}}
      <circle cx="32" cy="32" r="{{ $radioDjibr }}" fill="none" stroke="{{ $medioDjibr }}" stroke-width="{{ $grosorAvanceDjibr + 0.25 }}" stroke-dasharray="{{ round($avanceDjibr,4) }} {{ round($longitudDjibr,4) }}" stroke-linecap="butt" transform="rotate(-90 32 32)" />
      <circle cx="32" cy="32" r="{{ $radioDjibr }}" fill="none" stroke="url(#{{ $identificadorDjibr }}-fill)" stroke-width="{{ $grosorAvanceDjibr }}" stroke-dasharray="{{ round($avanceDjibr,4) }} {{ round($longitudDjibr,4) }}" stroke-linecap="butt" transform="rotate(-90 32 32)" filter="url(#{{ $identificadorDjibr }}-relief)" />
      <circle cx="32" cy="32" r="{{ $radioDjibr }}" fill="none" stroke="url(#{{ $identificadorDjibr }}-sheen)" stroke-width="{{ $grosorAvanceDjibr * .23 }}" stroke-dasharray="{{ round($avanceDjibr,4) }} {{ round($longitudDjibr,4) }}" stroke-linecap="butt" transform="rotate(-90 32 32)" />
      @for ($i=1; $i<16; $i++)
        @if ($i * 100 / 16 < $progresoDjibr - .08)
          @php
            $anguloDjibr = -pi()/2 + 2*pi()*$i/16;
            $dentroDjibr = $radioDjibr - $grosorAvanceDjibr/2 + .25;
            $fueraDjibr = $radioDjibr + $grosorAvanceDjibr/2 - .25;
          @endphp
          <line x1="{{ 32 + $dentroDjibr*cos($anguloDjibr) }}" y1="{{ 32 + $dentroDjibr*sin($anguloDjibr) }}" x2="{{ 32 + $fueraDjibr*cos($anguloDjibr) }}" y2="{{ 32 + $fueraDjibr*sin($anguloDjibr) }}" stroke="#f2faff" stroke-opacity=".48" stroke-width=".36" stroke-linecap="round" />
        @endif
      @endfor
    </g>
  @endif
  <text class="djibr-gauge__num djibr-gauge__num--{{ $tema }}" x="32" y="32" text-anchor="middle" dominant-baseline="central">{{ $etiqueta }}</text>
</svg>
@else
<svg class="djibr-gauge__svg" viewBox="0 0 64 64" width="64" height="64" role="img" aria-label="Indicador {{ $etiqueta }}">
    {{-- La escala original se conserva: rojo a verde. No cambia ningun valor calculado. --}}
    @foreach ($segmentos as $segmento)
        @php
            $colorBase = \App\Djibr\Panel\GaugeSegmentos::colorVacio(($segmento['indice'] + 0.5) * (360 / \App\Djibr\Panel\GaugeSegmentos::SEGMENTOS));
        @endphp
        <path d="{{ $segmento['d'] }}" fill="none" stroke="{{ $colorBase }}" stroke-opacity=".60" stroke-width="{{ $grosor }}" />
        @if ($segmento['lleno'])
            <path d="{{ $segmento['d'] }}" fill="none" stroke="{{ $segmento['color'] }}" stroke-opacity=".78" stroke-width="{{ $grosor }}" />
        @endif
        <path d="{{ $segmento['d'] }}" fill="none" stroke="#ffffff" stroke-opacity=".48" stroke-width="1.5" transform="translate(0 -1.4)" pointer-events="none" />
    @endforeach
    <circle cx="32" cy="32" r="19" fill="#ffffff" fill-opacity=".37" />
    <circle cx="32" cy="32" r="18" fill="none" stroke="#ffffff" stroke-opacity=".48" stroke-width="1" />
    <text class="djibr-gauge__num djibr-gauge__num--{{ $tema }}" x="32" y="32" text-anchor="middle" dominant-baseline="central">{{ $etiqueta }}</text>
</svg>

@endif
