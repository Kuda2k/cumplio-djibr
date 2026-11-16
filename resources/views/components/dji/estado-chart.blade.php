@props(['panel'])
<div class="dji-estado" data-testid="estado-panel"></div>
<div class="dji-estado__titulo">DJI por estado {{ $panel->anio }}</div>
<div class="dji-estado__badge" data-testid="estado-badge">{{ $panel->porEstado->total() }}</div>
<x-dji.bars :resumen="$panel->porEstado"/>
@if ($panel->porEstado->otrosDetalle() !== [])
    <div class="dji-estado__otros" data-testid="estado-otros">Otros estados: {{ $panel->porEstado->otros() }} ({{ collect($panel->porEstado->otrosDetalle())->map(fn ($n, $rotulo) => "{$rotulo} {$n}")->implode(', ') }})</div>
@endif
<x-dji.pie :resumen="$panel->porEstado"/>
