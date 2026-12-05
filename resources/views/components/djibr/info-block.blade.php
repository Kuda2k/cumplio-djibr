@props(['panel'])
@php
    $entidad = $panel->entidad;
    $meses = \App\Djibr\Support\FechaEs::MESES;
    $textos = [
        1 => ['Entidad', $entidad->nombre],
        2 => ['Titular', $entidad->titular],
        3 => ['Funcionario Responsable', $entidad->funcionarioResponsable],
        4 => ['Operador', $entidad->operador],
        7 => ['Inicio', '01/01/'.$panel->anio],
        8 => ['Fin', '31/12/'.$panel->anio],
    ];
@endphp
<form class="djibr-info" method="GET" action="{{ route('panel') }}" x-data="selectorPeriodo">
    @foreach ([1, 2, 3, 4, 5, 6, 7, 8] as $n)
        <div class="djibr-info__fila djibr-info__fila--{{ $n }}">
            <span class="djibr-info__vineta">::</span>
            <span class="djibr-info__etiqueta" @if ($n === 1) data-testid="info-label-entidad" @endif>{{ $textos[$n][0] ?? ($n === 5 ? 'Año' : 'Mes') }}</span>
            <span class="djibr-info__dos-puntos">:</span>

            @if ($n === 5)
                <select class="djibr-info__select djibr-info__select--anio" name="anio" data-testid="info-select-anio" aria-label="Año" @change="enviar">
                    @foreach ($panel->anios as $a)
                        <option value="{{ $a }}" @selected($a === $panel->anio)>{{ $a }}</option>
                    @endforeach
                </select>
                <svg class="djibr-info__flecha" width="8" height="5" viewBox="0 0 8 5" aria-hidden="true"><path d="M1 1l3 3 3-3"/></svg>
            @elseif ($n === 6)
                <select class="djibr-info__select djibr-info__select--mes" name="mes" data-testid="info-select-mes" aria-label="Mes" @change="enviar">
                    @foreach ($meses as $numero => $nombre)
                        <option value="{{ $numero }}" @selected($numero === $panel->mes)>{{ $nombre }}</option>
                    @endforeach
                </select>
                <svg class="djibr-info__flecha" width="8" height="5" viewBox="0 0 8 5" aria-hidden="true"><path d="M1 1l3 3 3-3"/></svg>
            @else
                <span class="djibr-info__valor" @if ($n === 8) data-testid="info-valor-fin" @endif>{{ $textos[$n][1] }}</span>
            @endif
        </div>
    @endforeach
</form>
