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
      <div class="djibr-mo-content djibr-fn-content djibr-fn-create-content">
        @if(session('ok'))<div class="djibr-fn-alert success" role="status">{{ session('ok') }}</div>@endif
        @if($errors->any())<div class="djibr-fn-alert error" role="alert">{{ $errors->first() }}</div>@endif

        <div class="djibr-mo-toolbar"><h3>Crear calendario anual</h3><a href="{{ route('djibr.feriados-nacionales.index') }}" class="djibr-mo-btn djibr-mo-btn--light djibr-fn-link">Volver</a></div>
        <section class="djibr-fn-card djibr-fn-create-card" aria-labelledby="djibrFnCreateTitle">
          <h4 id="djibrFnCreateTitle">Seleccionar año</h4>
          <form method="GET" action="{{ route('djibr.feriados-nacionales.index') }}" id="djibrFnCreateForm" class="djibr-fn-form djibr-fn-year-picker">
            <label class="djibr-fn-field" for="djibrFnSelectedYear">Año
              <select id="djibrFnSelectedYear" name="anio" required>
                @for($year = 2100; $year >= 2000; $year--)
                  <option value="{{ $year }}" @selected($year === (int) $anioSugerido)>{{ $year }}</option>
                @endfor
              </select>
            </label>
            <button type="submit" class="djibr-mo-btn djibr-mo-btn--primary" id="djibrFnOpenYear" data-base="{{ url('/administracion/feriados-nacionales/anios') }}">Continuar</button>
          </form>
        </section>
      </div>
    </main>
  </section>
</div>
@endsection
@push('scripts')
<script defer src="{{ asset('djibr/feriados-nacionales/feriados-nacionales.js') }}?v={{ filemtime(public_path('djibr/feriados-nacionales/feriados-nacionales.js')) }}"></script>
@endpush
