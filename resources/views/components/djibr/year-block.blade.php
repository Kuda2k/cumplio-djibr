@props(['bloque', 'indice'])
@php($y = $bloque->anio)
<section class="djibr-bloque djibr-bloque--{{ $indice }}">
    <div class="djibr-bloque__header" data-testid="bloque-{{ $y }}-header">{{ $y }} ({{ $bloque->total }})</div>

    @foreach ($bloque->filas as $fila)
        @php($op = $fila->op)
        <div class="djibr-fila djibr-fila--{{ $op->slug() }}">
            <div class="djibr-fila__tab djibr-fila__tab--{{ $op->slug() }}" data-testid="bloque-{{ $y }}-tab-{{ $op->value }}"><span>{{ $op->pestana() }}</span></div>
            <div class="djibr-fila__box djibr-fila__box--{{ $op->slug() }}" data-testid="bloque-{{ $y }}-box-{{ $op->value }}"></div>

            @foreach ($fila->botones as $boton)
                <x-djibr.report-button :boton="$boton" :tema="$op->slug()" :testid="'bloque-'.$y.'-btn-'.$op->value.'-'.$boton->tipo"/>
            @endforeach

            <div class="djibr-fila__gauge" data-testid="bloque-{{ $y }}-gauge-{{ $op->value }}">
                <x-djibr.gauge :pct="$fila->pct" :valor="$fila->gauge" :op="$op"/>
            </div>
        </div>
    @endforeach

    @if ($bloque->sinCarga)
        <p class="djibr-bloque__sin-carga">Sin carga — súbela en Data</p>
    @endif
</section>
