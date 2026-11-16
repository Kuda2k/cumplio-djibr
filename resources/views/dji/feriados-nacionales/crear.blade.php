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
      <div class="dji-mo-content dji-fn-content dji-fn-create-content">
        @if(session('ok'))<div class="dji-fn-alert success" role="status">{{ session('ok') }}</div>@endif
        @if($errors->any())<div class="dji-fn-alert error" role="alert">{{ $errors->first() }}</div>@endif

        <div class="dji-mo-toolbar"><h3>Crear calendario anual</h3><a href="{{ route('dji.feriados-nacionales.index') }}" class="dji-mo-btn dji-mo-btn--light dji-fn-link">Volver</a></div>
        <section class="dji-fn-card dji-fn-create-card" aria-labelledby="djiFnCreateTitle">
          <h4 id="djiFnCreateTitle">Seleccionar año</h4>
          <form method="GET" action="{{ route('dji.feriados-nacionales.index') }}" id="djiFnCreateForm" class="dji-fn-form dji-fn-year-picker">
            <label class="dji-fn-field" for="djiFnSelectedYear">Año
              <select id="djiFnSelectedYear" name="anio" required>
                @for($year = 2100; $year >= 2000; $year--)
                  <option value="{{ $year }}" @selected($year === (int) $anioSugerido)>{{ $year }}</option>
                @endfor
              </select>
            </label>
            <button type="submit" class="dji-mo-btn dji-mo-btn--primary" id="djiFnOpenYear" data-base="{{ url('/administracion/feriados-nacionales/anios') }}">Continuar</button>
          </form>
        </section>
      </div>
    </main>
  </section>
</div>
@endsection
@push('scripts')
<script defer src="{{ asset('dji/feriados-nacionales/feriados-nacionales.js') }}?v={{ filemtime(public_path('dji/feriados-nacionales/feriados-nacionales.js')) }}"></script>
@endpush
