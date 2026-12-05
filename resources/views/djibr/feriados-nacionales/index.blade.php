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

        <div class="djibr-mo-toolbar">
          <div>
            <h3>Calendarios nacionales</h3>
            <p class="djibr-fn-caption">Selecciona un año para consultar o administrar sus feriados registrados.</p>
          </div>
          <button type="button" class="djibr-mo-btn djibr-mo-btn--primary" id="djibrFnOpenModal" aria-haspopup="dialog" aria-controls="djibrFnCreateDialog">+ Crear año</button>
        </div>
        <section class="djibr-fn-year-cards" aria-label="Calendarios nacionales registrados">
          @forelse($anios as $registro)
            <article class="djibr-fn-year-card">
              <div class="djibr-fn-year-card-head">
                <span class="djibr-fn-year-label">AÑO</span>
                <strong class="djibr-fn-year-value">{{ $registro->anio }}</strong>
              </div>
              <div class="djibr-fn-year-card-body">
                <span class="djibr-fn-year-count">{{ $registro->total }}</span>
                <span class="djibr-fn-year-count-label">{{ (int) $registro->total === 1 ? 'feriado registrado' : 'feriados registrados' }}</span>
              </div>
              <a class="djibr-fn-year-open" href="{{ route('djibr.feriados-nacionales.anio', $registro->anio) }}">Editar <span aria-hidden="true">›</span></a>
            </article>
          @empty
            <div class="djibr-fn-year-empty">
              <strong>No hay calendarios nacionales guardados.</strong>
              <p>Utiliza «Crear año» para habilitar el primer calendario.</p>
            </div>
          @endforelse
        </section>
        <dialog class="djibr-fn-dialog" id="djibrFnCreateDialog" aria-labelledby="djibrFnModalTitle">
          <form method="POST" action="{{ route('djibr.feriados-nacionales.crear-anio') }}" class="djibr-fn-dialog-form">
            @csrf
            <div class="djibr-fn-dialog-head">
              <h3 id="djibrFnModalTitle">Crear calendario anual</h3>
              <button class="djibr-fn-dialog-close" type="button" data-close-dialog aria-label="Cerrar">×</button>
            </div>
            <label class="djibr-fn-field" for="djibrFnModalYear">Año
              <select name="anio" id="djibrFnModalYear" required>
                <option value="">Seleccionar año</option>
                @for($year = 2019; $year <= 2035; $year++)
                  <option value="{{ $year }}" @disabled(in_array($year, $aniosExistentes, true))>{{ $year }}{{ in_array($year, $aniosExistentes, true) ? ' · registrado' : '' }}</option>
                @endfor
              </select>
            </label>
            <div class="djibr-fn-dialog-actions">
              <button type="button" class="djibr-mo-btn djibr-mo-btn--light" data-close-dialog>Cancelar</button>
              <button type="submit" class="djibr-mo-btn djibr-mo-btn--primary">Crear año</button>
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
