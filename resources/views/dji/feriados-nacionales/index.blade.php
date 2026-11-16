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

        <div class="dji-mo-toolbar">
          <div>
            <h3>Calendarios nacionales</h3>
            <p class="dji-fn-caption">Selecciona un año para consultar o administrar sus feriados registrados.</p>
          </div>
          <button type="button" class="dji-mo-btn dji-mo-btn--primary" id="djiFnOpenModal" aria-haspopup="dialog" aria-controls="djiFnCreateDialog">+ Crear año</button>
        </div>
        <section class="dji-fn-year-cards" aria-label="Calendarios nacionales registrados">
          @forelse($anios as $registro)
            <article class="dji-fn-year-card">
              <div class="dji-fn-year-card-head">
                <span class="dji-fn-year-label">AÑO</span>
                <strong class="dji-fn-year-value">{{ $registro->anio }}</strong>
              </div>
              <div class="dji-fn-year-card-body">
                <span class="dji-fn-year-count">{{ $registro->total }}</span>
                <span class="dji-fn-year-count-label">{{ (int) $registro->total === 1 ? 'feriado registrado' : 'feriados registrados' }}</span>
              </div>
              <a class="dji-fn-year-open" href="{{ route('dji.feriados-nacionales.anio', $registro->anio) }}">Editar <span aria-hidden="true">›</span></a>
            </article>
          @empty
            <div class="dji-fn-year-empty">
              <strong>No hay calendarios nacionales guardados.</strong>
              <p>Utiliza «Crear año» para habilitar el primer calendario.</p>
            </div>
          @endforelse
        </section>
        <dialog class="dji-fn-dialog" id="djiFnCreateDialog" aria-labelledby="djiFnModalTitle">
          <form method="POST" action="{{ route('dji.feriados-nacionales.crear-anio') }}" class="dji-fn-dialog-form">
            @csrf
            <div class="dji-fn-dialog-head">
              <h3 id="djiFnModalTitle">Crear calendario anual</h3>
              <button class="dji-fn-dialog-close" type="button" data-close-dialog aria-label="Cerrar">×</button>
            </div>
            <label class="dji-fn-field" for="djiFnModalYear">Año
              <select name="anio" id="djiFnModalYear" required>
                <option value="">Seleccionar año</option>
                @for($year = 2019; $year <= 2035; $year++)
                  <option value="{{ $year }}" @disabled(in_array($year, $aniosExistentes, true))>{{ $year }}{{ in_array($year, $aniosExistentes, true) ? ' · registrado' : '' }}</option>
                @endfor
              </select>
            </label>
            <div class="dji-fn-dialog-actions">
              <button type="button" class="dji-mo-btn dji-mo-btn--light" data-close-dialog>Cancelar</button>
              <button type="submit" class="dji-mo-btn dji-mo-btn--primary">Crear año</button>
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
