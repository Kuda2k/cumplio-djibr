@extends('djibr.layouts.admin')
@push('styles')
<link rel="stylesheet" href="{{ asset('djibr/modelo-operativo/modelo-operativo.css') }}?v={{ filemtime(public_path('djibr/modelo-operativo/modelo-operativo.css')) }}">
<link rel="stylesheet" href="{{ asset('djibr/feriados-nacionales/feriados-nacionales.css') }}?v={{ filemtime(public_path('djibr/feriados-nacionales/feriados-nacionales.css')) }}">
@endpush
@section('content')
<div class="compliance-admin-wrap">
  <header class="compliance-admin-hero">
    <div><div class="compliance-admin-kicker">ADMINISTRACIÓN</div><h1>{{ $systemHeroTitle }}</h1></div>
    <div class="compliance-admin-hero-actions"><a href="{{ $coreUrl ?? 'https://core.test/sistemas' }}" class="compliance-admin-pill compliance-admin-pill--blue">Plataforma Core</a></div>
  </header>
  <section class="compliance-admin-shell">
    <aside class="compliance-admin-sidebar" aria-label="Administración DJIBR">
      <div class="compliance-admin-sidebar-head"><strong>Administración</strong><span>Configuración del sistema</span></div>
      <nav class="compliance-admin-nav">
        <a class="djibr-mo-nav-link" href="{{ route('djibr.admin.dashboard') }}">Inicio</a>
        <a class="djibr-mo-nav-link is-active" aria-current="page" href="{{ route('djibr.feriados-nacionales.index') }}">Feriados Nacionales</a>
        <a class="djibr-mo-nav-link" href="{{ route('djibr.modelos.index') }}">Modelo Operativo</a>
        <a class="djibr-mo-nav-link" href="{{ route('djibr.admin.dashboard', ['panel'=>'catalogo-datos']) }}">Catálogo de datos</a>
      </nav>
    </aside>
    <main class="djibr-mo-main">
      <header class="djibr-mo-head"><div><h2>Feriados Nacionales</h2><p>Administración del calendario nacional por año</p></div></header>
      <div class="djibr-mo-content djibr-fn-content">
        @if(session('ok'))<div class="djibr-fn-alert success" role="status">{{ session('ok') }}</div>@endif
        @if($errors->any())<div class="djibr-fn-alert error" role="alert">{{ $errors->first() }}</div>@endif

        <div class="djibr-mo-toolbar djibr-fn-detail-toolbar">
          <div><h3>Calendario nacional <strong>{{ $anio }}</strong></h3></div>
          <a href="{{ route('djibr.feriados-nacionales.index') }}" class="djibr-mo-btn djibr-mo-btn--light djibr-fn-link">Volver</a>
        </div>

        <div class="djibr-fn-entry-grid">
          <section class="djibr-fn-card">
            <header class="djibr-fn-section-head"><h4>Agregar feriado</h4></header>
            <form action="{{ route('djibr.feriados-nacionales.store') }}" method="POST" class="djibr-fn-one-form">
              @csrf
              <input type="hidden" name="anio" value="{{ $anio }}">
              <label class="djibr-fn-field">Fecha
                <input data-djibr-date-mask type="text" name="fecha" inputmode="numeric" placeholder="dd/mm/aaaa" maxlength="10"
                  pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" value="{{ old('fecha') }}" required autocomplete="off" aria-label="Fecha en formato día mes año">
              </label>
              <label class="djibr-fn-field">Descripción
                <input type="text" name="motivo" placeholder="Descripción del feriado" maxlength="200" value="{{ old('motivo') }}" required>
              </label>
              <button type="submit" class="djibr-mo-btn djibr-mo-btn--primary">Guardar</button>
            </form>
          </section>

          <section class="djibr-fn-card">
            <header class="djibr-fn-section-head"><h4>Carga masiva — Excel</h4></header>
            <a class="djibr-fn-template-download" href="{{ asset('djibr/feriados-nacionales/plantilla_feriados_nacionales.xlsx') }}" download="Plantilla_Feriados_Nacionales.xlsx">Descargar plantilla Excel (.xlsx)</a>
            <form method="POST" action="{{ route('djibr.feriados-nacionales.import') }}" enctype="multipart/form-data" class="djibr-fn-import-v5">
              @csrf
              <input type="hidden" name="anio" value="{{ $anio }}">
              <label class="djibr-fn-field">Archivo Excel o CSV
                <input type="file" name="archivo" accept=".xlsx,.csv,.txt" required>
              </label>
              <button type="submit" class="djibr-mo-btn djibr-mo-btn--primary">Importar</button>
            </form>
            <p class="djibr-fn-caption">Fechas siempre en dd/mm/aaaa (ejemplo: 03/11/2026). Máximo 300 registros; no sobrescribe fechas existentes.</p>
          </section>
        </div>

        <section class="djibr-fn-card">
          <header class="djibr-fn-section-head"><h4>Feriados {{ $anio }}</h4><span>{{ $feriados->count() }} registros</span></header>
          <div class="djibr-mo-table-wrap">
            <table class="djibr-mo-table djibr-fn-record-table">
              <thead><tr><th>ID</th><th>Fecha</th><th>Descripción</th><th>Acciones</th></tr></thead>
              <tbody>
                @forelse($feriados as $feriado)
                  <tr>
                    <td class="djibr-fn-center">{{ $loop->iteration }}</td>
                    <td class="djibr-fn-center">{{ $feriado->fecha->format('d/m/Y') }}</td>
                    <td>{{ $feriado->motivo }}</td>
                    <td class="djibr-fn-actions-cell">
                      <div class="djibr-fn-icon-actions">
                        <button type="button" class="djibr-fn-icon-btn" data-djibr-edit-open
                          data-action="{{ route('djibr.feriados-nacionales.update', $feriado->id) }}"
                          data-fecha="{{ $feriado->fecha->format('d/m/Y') }}"
                          data-motivo="{{ $feriado->motivo }}"
                          aria-label="Editar feriado {{ $loop->iteration }}" title="Editar feriado">
                          <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L9 17l-4 1 1-4Z"/></svg>
                        </button>
                        <form method="POST" action="{{ route('djibr.feriados-nacionales.destroy', $feriado->id) }}" class="djibr-fn-delete-form">
                          @csrf @method('DELETE')
                          <button type="submit" class="djibr-fn-icon-btn djibr-fn-icon-btn--danger" aria-label="Eliminar feriado {{ $loop->iteration }}" title="Eliminar feriado">
                            <svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 10v7M14 10v7"/></svg>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="4" class="djibr-mo-empty">Todavía no se registraron feriados para este año.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </section>

        <dialog id="djibrFnEditDialog" class="djibr-fn-dialog djibr-fn-edit-dialog" aria-labelledby="djibrFnEditTitle">
          <form id="djibrFnEditForm" method="POST" class="djibr-fn-dialog-form">
            @csrf @method('PUT')
            <div class="djibr-fn-dialog-head">
              <h3 id="djibrFnEditTitle">Editar feriado nacional</h3>
              <button type="button" class="djibr-fn-dialog-close" data-close-edit-dialog aria-label="Cerrar">×</button>
            </div>
            <label class="djibr-fn-field">Fecha
              <input id="djibrFnEditFecha" data-djibr-date-mask type="text" name="fecha" placeholder="dd/mm/aaaa" maxlength="10" inputmode="numeric" pattern="[0-9]{2}/[0-9]{2}/[0-9]{4}" autocomplete="off" required>
            </label>
            <label class="djibr-fn-field">Descripción
              <input id="djibrFnEditMotivo" type="text" name="motivo" maxlength="200" required>
            </label>
            <div class="djibr-fn-dialog-actions">
              <button type="button" class="djibr-mo-btn djibr-mo-btn--light" data-close-edit-dialog>Cancelar</button>
              <button type="submit" class="djibr-mo-btn djibr-mo-btn--primary">Guardar cambios</button>
            </div>
          </form>
        </dialog>
      </div>
    </main>
  </section>
</div>
@endsection
@push('scripts')
<script defer src="{{ asset('djibr/feriados-nacionales/feriados-nacionales.js') }}?v={{ filemtime(public_path('djibr/feriados-nacionales/feriados-nacionales.js')) }}"></script>
@endpush
