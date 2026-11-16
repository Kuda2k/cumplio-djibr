@extends('dji.layouts.admin')
@push('styles')
<link rel="stylesheet" href="{{ asset('dji/modelo-operativo/modelo-operativo.css') }}?v={{ filemtime(public_path('dji/modelo-operativo/modelo-operativo.css')) }}">
<link rel="stylesheet" href="{{ asset('dji/feriados-nacionales/feriados-nacionales.css') }}?v={{ filemtime(public_path('dji/feriados-nacionales/feriados-nacionales.css')) }}">
@endpush
@section('content')
<div class="compliance-admin-wrap">
  <header class="compliance-admin-hero">
    <div><div class="compliance-admin-kicker">ADMINISTRACIÓN</div><h1>{{ $systemHeroTitle }}</h1></div>
    <div class="compliance-admin-hero-actions"><a href="{{ $coreUrl ?? 'https://core.test/sistemas' }}" class="compliance-admin-pill compliance-admin-pill--blue">Plataforma Core</a></div>
  </header>
  <section class="compliance-admin-shell">
    <aside class="compliance-admin-sidebar" aria-label="Administración DJI">
      <div class="compliance-admin-sidebar-head"><strong>Administración</strong><span>Configuración del sistema</span></div>
      <nav class="compliance-admin-nav">
        <a class="dji-mo-nav-link" href="{{ route('dji.admin.dashboard') }}">Inicio</a>
        <a class="dji-mo-nav-link is-active" aria-current="page" href="{{ route('dji.feriados-nacionales.index') }}">Feriados Nacionales</a>
        <a class="dji-mo-nav-link" href="{{ route('dji.modelos.index') }}">Modelo Operativo</a>
        <a class="dji-mo-nav-link" href="{{ route('dji.admin.dashboard', ['panel'=>'catalogo-datos']) }}">Catálogo de datos</a>
      </nav>
    </aside>
    <main class="dji-mo-main">
      <header class="dji-mo-head"><div><h2>Feriados Nacionales</h2><p>Administración del calendario nacional por año</p></div></header>
      <div class="dji-mo-content dji-fn-content">
        @if(session('ok'))<div class="dji-fn-alert success" role="status">{{ session('ok') }}</div>@endif
        @if($errors->any())<div class="dji-fn-alert error" role="alert">{{ $errors->first() }}</div>@endif

        <div class="dji-mo-toolbar dji-fn-detail-toolbar">
          <div><h3>Calendario nacional <strong>{{ $anio }}</strong></h3></div>
          <a href="{{ route('dji.feriados-nacionales.index') }}" class="dji-mo-btn dji-mo-btn--light dji-fn-link">Volver</a>
        </div>

        <div class="dji-fn-entry-grid">
          <section class="dji-fn-card">
            <header class="dji-fn-section-head"><h4>Agregar feriado</h4></header>
            <form action="{{ route('dji.feriados-nacionales.store') }}" method="POST" class="dji-fn-one-form">
              @csrf
              <input type="hidden" name="anio" value="{{ $anio }}">
              <label class="dji-fn-field">Fecha
                <input data-dji-date-mask type="text" name="fecha" inputmode="numeric" placeholder="dd/mm/aaaa" maxlength="10"
                  pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" value="{{ old('fecha') }}" required autocomplete="off" aria-label="Fecha en formato día mes año">
              </label>
              <label class="dji-fn-field">Descripción
                <input type="text" name="motivo" placeholder="Descripción del feriado" maxlength="200" value="{{ old('motivo') }}" required>
              </label>
              <button type="submit" class="dji-mo-btn dji-mo-btn--primary">Guardar</button>
            </form>
          </section>

          <section class="dji-fn-card">
            <header class="dji-fn-section-head"><h4>Carga masiva — Excel</h4></header>
            <a class="dji-fn-template-download" href="{{ asset('dji/feriados-nacionales/plantilla_feriados_nacionales.xlsx') }}" download="Plantilla_Feriados_Nacionales.xlsx">Descargar plantilla Excel (.xlsx)</a>
            <form method="POST" action="{{ route('dji.feriados-nacionales.import') }}" enctype="multipart/form-data" class="dji-fn-import-v5">
              @csrf
              <input type="hidden" name="anio" value="{{ $anio }}">
              <label class="dji-fn-field">Archivo Excel o CSV
                <input type="file" name="archivo" accept=".xlsx,.csv,.txt" required>
              </label>
              <button type="submit" class="dji-mo-btn dji-mo-btn--primary">Importar</button>
            </form>
            <p class="dji-fn-caption">Fechas siempre en dd/mm/aaaa (ejemplo: 03/11/2026). Máximo 300 registros; no sobrescribe fechas existentes.</p>
          </section>
        </div>

        <section class="dji-fn-card">
          <header class="dji-fn-section-head"><h4>Feriados {{ $anio }}</h4><span>{{ $feriados->count() }} registros</span></header>
          <div class="dji-mo-table-wrap">
            <table class="dji-mo-table dji-fn-record-table">
              <thead><tr><th>ID</th><th>Fecha</th><th>Descripción</th><th>Acciones</th></tr></thead>
              <tbody>
                @forelse($feriados as $feriado)
                  <tr>
                    <td class="dji-fn-center">{{ $loop->iteration }}</td>
                    <td class="dji-fn-center">{{ $feriado->fecha->format('d/m/Y') }}</td>
                    <td>{{ $feriado->motivo }}</td>
                    <td class="dji-fn-actions-cell">
                      <div class="dji-fn-icon-actions">
                        <button type="button" class="dji-fn-icon-btn" data-dji-edit-open
                          data-action="{{ route('dji.feriados-nacionales.update', $feriado->id) }}"
                          data-fecha="{{ $feriado->fecha->format('d/m/Y') }}"
                          data-motivo="{{ $feriado->motivo }}"
                          aria-label="Editar feriado {{ $loop->iteration }}" title="Editar feriado">
                          <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L9 17l-4 1 1-4Z"/></svg>
                        </button>
                        <form method="POST" action="{{ route('dji.feriados-nacionales.destroy', $feriado->id) }}" class="dji-fn-delete-form">
                          @csrf @method('DELETE')
                          <button type="submit" class="dji-fn-icon-btn dji-fn-icon-btn--danger" aria-label="Eliminar feriado {{ $loop->iteration }}" title="Eliminar feriado">
                            <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 10v7M14 10v7"/></svg>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="4" class="dji-mo-empty">Todavía no se registraron feriados para este año.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </section>

        <dialog id="djiFnEditDialog" class="dji-fn-dialog dji-fn-edit-dialog" aria-labelledby="djiFnEditTitle">
          <form id="djiFnEditForm" method="POST" class="dji-fn-dialog-form">
            @csrf @method('PUT')
            <div class="dji-fn-dialog-head">
              <h3 id="djiFnEditTitle">Editar feriado nacional</h3>
              <button type="button" class="dji-fn-dialog-close" data-close-edit-dialog aria-label="Cerrar">×</button>
            </div>
            <label class="dji-fn-field">Fecha
              <input id="djiFnEditFecha" data-dji-date-mask type="text" name="fecha" placeholder="dd/mm/aaaa" maxlength="10" inputmode="numeric" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" autocomplete="off" required>
            </label>
            <label class="dji-fn-field">Descripción
              <input id="djiFnEditMotivo" type="text" name="motivo" maxlength="200" required>
            </label>
            <div class="dji-fn-dialog-actions">
              <button type="button" class="dji-mo-btn dji-mo-btn--light" data-close-edit-dialog>Cancelar</button>
              <button type="submit" class="dji-mo-btn dji-mo-btn--primary">Guardar cambios</button>
            </div>
          </form>
        </dialog>
      </div>
    </main>
  </section>
</div>
@endsection
@push('scripts')
<script defer src="{{ asset('dji/feriados-nacionales/feriados-nacionales.js') }}?v={{ filemtime(public_path('dji/feriados-nacionales/feriados-nacionales.js')) }}"></script>
@endpush
