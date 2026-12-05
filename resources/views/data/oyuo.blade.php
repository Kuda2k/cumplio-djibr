@extends('layouts.shell')
@push('cabecera')
<link rel="stylesheet" href="{{ asset('djibr/oyuo/directorio-f41d.css') }}?v=6">
<link rel="stylesheet" href="{{ asset('djibr/shared/djibr-data-navegacion.css') }}?v=6">
<link rel="stylesheet" href="{{ asset('djibr/shared/djibr-f43-kpis.css') }}?v=1">
<script defer src="{{ asset('djibr/oyuo/directorio-f41d.js') }}?v=F71R2_20261113"></script>
@endpush
@section('contenido')
<div class="djibr-card" data-testid="data-card"></div>
<div class="djibr-pantalla djibr-oyuo djibr-oyuo--f41d" data-testid="pantalla-oyuo">
    @include('data.partials.navegacion', ['navAnios' => $anios, 'navAnio' => $anio, 'navTab' => 'oyuo'])
    <section class="djibr-oyuo__hero">
      <div class="djibr-oyuo__heading"><p class="djibr-oyuo__eyebrow">DIRECTORIO INSTITUCIONAL</p>
        <h2>Sujetos obligados vinculados con su respectivo órgano o unidad orgánica</h2>
        @unless($errorCatalogo)
          <div class="djibr-oyuo__catalog-badge" role="status" title="Catálogo institucional consultado a CORE para la entidad activa">
            <span class="djibr-oyuo__catalog-dot" aria-hidden="true"></span>
            Catálogo disponible: {{ count($catalogo) }} órganos y unidades orgánicas
          </div>
        @endunless</div>
      <div class="djibr-oyuo__stats">
        <div><strong data-oyuo-total>{{ $total }}</strong><span>Registros</span></div>
        <div><strong data-oyuo-vinculados>{{ $vinculados }}</strong><span>Vinculados</span></div>
        <div><strong data-oyuo-pendientes>{{ $total - $vinculados }}</strong><span>Pendientes</span></div>
      </div>
    </section>
    @if ($errorCatalogo)<div class="djibr-oyuo__alert" role="alert">{{ $errorCatalogo }}</div>@endif
    @if(session('oyuo_ok'))<div class="djibr-oyuo__notice" role="status">{{ session('oyuo_ok') }}</div>@endif
    @if ($errors->any())<div class="djibr-oyuo__alert" role="alert">{{ $errors->first() }}</div>@endif
    <section class="djibr-oyuo__panel">
      <form class="djibr-oyuo__filters" method="GET" action="{{ route('data.oyuo', [], false) }}" role="search">
        <input type="hidden" name="anio" value="{{ $anio }}">
        <label class="djibr-oyuo__search">Buscar por nombre, DNI o cargo
          <input type="search" name="buscar" maxlength="100" value="{{ $buscar }}" placeholder="Buscar sujeto o cargo...">
        </label>
        <button class="djibr-oyuo__primary" type="submit">Buscar</button>
        <label class="djibr-oyuo__status-select">Vinculación
          <select name="estado"><option value="todos" @selected($estado==='todos')>Todos</option><option value="pendientes" @selected($estado==='pendientes')>Pendientes</option><option value="vinculados" @selected($estado==='vinculados')>Vinculados</option></select>
        </label>
        <button class="djibr-oyuo__primary" type="submit">Aplicar filtros</button>
        <a class="djibr-oyuo__secondary" href="{{ route('data.oyuo',['anio'=>$anio],false) }}">Limpiar búsqueda y filtros</a>
      </form>
      <div class="djibr-oyuo__scroll">
        <table class="djibr-tabla djibr-oyuo__table" data-testid="tabla-sujetos-oyuo">
          <thead><tr><th>ID</th><th>Nombres y Apellidos</th><th>DNI</th><th>Cargo</th><th>Órgano o Unidad Orgánica</th><th>Estado</th></tr></thead>
          <tbody>
          @forelse ($registros as $fila)
            <tr id="oyuo-sujeto-{{ $fila->id }}">
              <td class="djibr-oyuo__muted">{{ $registros->firstItem()+$loop->index }}</td>
              <td class="djibr-oyuo__name">{{ mb_convert_case(mb_strtolower($fila->nombre,'UTF-8'),MB_CASE_TITLE,'UTF-8') }}</td>
              <td class="djibr-oyuo__mono">{{ $fila->dni }}</td>
              <td class="djibr-oyuo__cargo">{{ mb_convert_case(mb_strtolower($fila->cargo,'UTF-8'),MB_CASE_TITLE,'UTF-8') }}</td>
              <td class="djibr-oyuo__assign-cell">
                @if ($puedeAsignar)
                  <form action="{{ route('data.oyuo.asignar',['sujeto'=>$fila->id,'buscar'=>$buscar,'estado'=>$estado,'page'=>$registros->currentPage()],false) }}" method="POST" class="djibr-oyuo__assign-form" data-oyuo-form>
                    @csrf
                    <input type="hidden" name="anio" value="{{ $anio }}">
                    <input type="hidden" name="oyuo_core_id" value="{{ $fila->oyuo_core_id ?? '' }}" data-oyuo-id>
                    <div class="djibr-oyuo__combobox">
                      <input type="search" data-oyuo-search role="combobox" aria-expanded="false" aria-autocomplete="list" autocomplete="off" placeholder="Buscar órgano o unidad..." value="{{ isset($catalogo[(int) $fila->oyuo_core_id]) ? $catalogo[(int) $fila->oyuo_core_id]['nombre'] : '' }}" aria-label="Seleccionar órgano o unidad para {{ $fila->nombre }}">
                      <div class="djibr-oyuo__choices" data-oyuo-options role="listbox" hidden>
                        @foreach ($catalogo as $unidad)
                          <button type="button" data-oyuo-choice data-id="{{ $unidad['id'] }}" data-label="{{ $unidad['nombre'] }}" role="option">{{ $unidad['nombre'] }}</button>
                        @endforeach
                        <span class="djibr-oyuo__noresults" data-oyuo-noresults hidden>Sin coincidencias</span>
                      </div>
                    </div>
                    <button class="djibr-oyuo__save" type="submit" title="Guardar asignación">Guardar</button>
                    <span data-oyuo-save-status role="status" aria-live="polite" style="font-size:12px"></span>
                  </form>
                @else
                  <span class="djibr-oyuo__readonly">{{ $catalogo[(int) $fila->oyuo_core_id]['nombre'] ?? '-' }}</span>
                @endif
              </td>
              <td><span data-oyuo-state class="djibr-oyuo__pill {{ $fila->oyuo_core_id ? 'djibr-oyuo__pill--linked' : 'djibr-oyuo__pill--pending' }}">{{ $fila->oyuo_core_id ? 'Vinculado' : 'Pendiente' }}</span></td>
            </tr>
          @empty
            <tr><td colspan="6" class="djibr-oyuo__empty">Sin registros para los filtros seleccionados.</td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
      <div class="djibr-oyuo__footer">
        <span>Mostrando {{ $registros->count() }} de {{ $registros->total() }} resultados</span>
        @if ($registros->lastPage() > 1)
          <div>
            <nav class="djibr-paginas" aria-label="Páginas de sujetos obligados" data-testid="oyuo-paginas">
              <span class="djibr-paginas__texto">{{ $registros->perPage() }} registros por página · Página {{ $registros->currentPage() }} de {{ $registros->lastPage() }}</span>
              @if ($registros->currentPage() > 1)
                <a href="{{ $registros->previousPageUrl() }}">Anterior</a>
              @endif
              @foreach (range(max(1, $registros->currentPage() - 3), min($registros->lastPage(), $registros->currentPage() + 3)) as $n)
                <a href="{{ $registros->url($n) }}" @class(['djibr-paginas__actual' => $n === $registros->currentPage()]) @if($n === $registros->currentPage()) aria-current="page" @endif>{{ $n }}</a>
              @endforeach
              @if ($registros->hasMorePages())
                <a href="{{ $registros->nextPageUrl() }}">Siguiente</a>
              @endif
            </nav>
          </div>
        @endif
      </div>
    </section>
</div>
@endsection
