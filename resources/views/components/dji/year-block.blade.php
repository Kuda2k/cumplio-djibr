@props(['bloque', 'indice'])
@php($y = $bloque->anio)
<section class="dji-bloque dji-bloque--{{ $indice }}">
    <div class="dji-bloque__header" data-testid="bloque-{{ $y }}-header">{{ $y }} ({{ $bloque->total }})</div>

    @foreach ($bloque->filas as $fila)
        @php($op = $fila->op)
        <div class="dji-fila dji-fila--{{ $op->slug() }}">
            <div class="dji-fila__tab dji-fila__tab--{{ $op->slug() }}" data-testid="bloque-{{ $y }}-tab-{{ $op->value }}"><span>{{ $op->pestana() }}</span></div>
            <div class="dji-fila__box dji-fila__box--{{ $op->slug() }}" data-testid="bloque-{{ $y }}-box-{{ $op->value }}"></div>

            @foreach ($fila->botones as $boton)
                <x-dji.report-button :boton="$boton" :tema="$op->slug()" :testid="'bloque-'.$y.'-btn-'.$op->value.'-'.$boton->tipo"/>
            @endforeach

            <div class="dji-fila__gauge" data-testid="bloque-{{ $y }}-gauge-{{ $op->value }}">
                <x-dji.gauge :pct="$fila->pct" :valor="$fila->gauge" :op="$op"/>
            </div>
        </div>
    @endforeach

    @if ($bloque->sinCarga)
        <p class="dji-bloque__sin-carga">Sin carga — súbela en Data</p>
    @endif
</section>
