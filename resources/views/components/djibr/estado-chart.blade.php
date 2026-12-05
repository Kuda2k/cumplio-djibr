@props(['panel'])
<div class="djibr-estado" data-testid="estado-panel"></div>
<div class="djibr-estado__titulo">DJIBR por estado {{ $panel->anio }}</div>
<div class="djibr-estado__badge" data-testid="estado-badge">{{ $panel->porEstado->total() }}</div>
<x-djibr.bars :resumen="$panel->porEstado"/>
@if ($panel->porEstado->otrosDetalle() !== [])
    <div class="djibr-estado__otros" data-testid="estado-otros">Otros estados: {{ $panel->porEstado->otros() }} ({{ collect($panel->porEstado->otrosDetalle())->map(fn ($n, $rotulo) => "{$rotulo} {$n}")->implode(', ') }})</div>
@endif
<x-djibr.pie :resumen="$panel->porEstado"/>
