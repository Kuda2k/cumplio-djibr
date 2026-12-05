@extends('layouts.shell')
@push('cabecera')
<link rel="stylesheet" href="{{ asset('djibr/dashboard/dashboard-demo.css') }}?v=5711">
<script src="{{ asset('djibr/dashboard/dashboard-demo.js') }}?v=5711" defer></script>
@endpush
@section('contenido')
@php
    $opInicio = \App\Djibr\Calc\Oportunidad::INICIO;
    $opPeriodica = \App\Djibr\Calc\Oportunidad::PERIODICA;
    $opCese = \App\Djibr\Calc\Oportunidad::CESE;
    $fuentes = $dashboard['fuentes'];
    $observatorio = $dashboard['observatorio'];
@endphp
<main class="djibr-dash-v3" data-testid="dashboard-visual-demo" aria-label="Dashboard DJIBR" data-djibr-anio="{{ $anio }}">
  <div class="dash-shell-layout">
    @include('dashboard.partials.selector', ['vistaActiva' => '01', 'anioActivo' => $anio])
    <div class="dash-shell-content">
  <div class="dash-view" data-dash-view="normal">
    <div class="dash-toolbar dash-no-print">
      <nav class="dash-years" aria-label="Períodos del Dashboard">
        @foreach ($anios as $a)
          <a class="dash-year" href="{{ route('dashboard', ['anio' => $a]) }}" aria-current="{{ $a === $anio ? 'page' : 'false' }}" aria-label="Dashboard año {{ $a }}">{{ $a }}</a>
        @endforeach
      </nav>
      <div class="dash-actions">
        <button type="button" class="dash-immersive-button" data-action="immersive" aria-haspopup="dialog" aria-controls="dash-immersive-dialog">Pantalla completa</button>
        <button type="button" class="dash-pdf" data-action="print-pdf">Genera PDF</button>
        <a class="dash-return" href="{{ route('panel') }}">Regresar</a>
      </div>
    </div>
    <header class="dash-head"><h1>Dashboard 01: Monitoreo Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR) · {{ $anio }}</h1></header>
    @if ($dashboard['faltantes'] !== [])
      <p class="dash-coverage-note" role="status">Información incompleta del año {{ $anio }}: no existe carga de Monitoreo para {{ implode(', ', $dashboard['faltantes']) }}. Los consolidados se muestran sin datos hasta completar las tres oportunidades.</p>
    @endif
    <section class="dash-top" aria-label="Gráficos consolidados por año">
      <article class="dash-card dash-universe"><h2>Gráfico 1 · Universo DJIBR · {{ $anio }}</h2><div class="dash-universe-chart dash-chart"></div></article>
      <article class="dash-card"><h2>Gráfico 2 · DJIBR por oportunidad</h2><div class="dash-state-chart dash-chart"></div></article>
      <article class="dash-card"><h2>Gráfico 3 · DJIBR por estado y oportunidad</h2><div class="dash-chart-legend" data-legend="oportunidad"><span><i class="dash-swatch red"></i>No presentado</span><span><i class="dash-swatch orange"></i>Presentación tardía</span><span><i class="dash-swatch green"></i>Presentado</span></div><div class="dash-opportunity-chart dash-chart"></div></article>
      <article class="dash-card"><h2>Gráfico 4 · DJIBR por estado consolidado</h2><div class="dash-chart-legend" data-legend="consolidado"><span><i class="dash-swatch green"></i>Presentado</span><span><i class="dash-swatch orange"></i>Presentación tardía</span><span><i class="dash-swatch red"></i>No presentado</span></div><div class="dash-consolidated-chart dash-chart"></div></article>
      <article class="dash-card"><h2>Gráfico 5 · DJIBR por estado (%)</h2><div class="dash-chart-legend" data-legend="porcentaje"><span><i class="dash-swatch green"></i>Presentado</span><span><i class="dash-swatch orange"></i>Tardía</span><span><i class="dash-swatch red"></i>No presentado</span></div><div class="dash-percent-chart dash-chart"></div></article>
    </section>
    <section class="dash-lower" aria-label="Tendencia de DJIBR y cuatro avances">
      <div class="dash-rail dash-rail--left" aria-label="Inicio y Periódica">
        <article class="dash-ring-card dash-ring-card--inicio" data-ring="inicio"><h2>Avance %<br>Nivel de cumplimiento<br>presentación DJIBR Inicio</h2><div class="dash-ring-chart"><x-djibr.gauge :pct="$fuentes['inicio']['pct'] ?? null" :valor="$fuentes['inicio']['gauge'] ?? null" :op="$opInicio" /></div></article>
        <article class="dash-ring-card dash-ring-card--periodica" data-ring="periodica"><h2>Avance %<br>Nivel de cumplimiento<br>presentación DJIBR Periódica</h2><div class="dash-ring-chart"><x-djibr.gauge :pct="$fuentes['periodica']['pct'] ?? null" :valor="$fuentes['periodica']['gauge'] ?? null" :op="$opPeriodica" /></div></article>
      </div>
      <article class="dash-card dash-trend"><h2>Gráfico 6 · Tendencia de presentación de DJIBR</h2><div class="dash-trend-legend"><span class="dash-key dash-key--green">Presentado en plazo</span><span class="dash-key dash-key--orange">Presentación tardía</span><span class="dash-key dash-key--blue">Programado</span></div><div class="dash-trend-chart dash-chart"></div></article>
      <div class="dash-rail dash-rail--right" aria-label="Cese y Observatorio">
        <article class="dash-ring-card dash-ring-card--cese" data-ring="cese"><h2>Avance %<br>Nivel de cumplimiento<br>presentación DJIBR Cese</h2><div class="dash-ring-chart"><x-djibr.gauge :pct="$fuentes['cese']['pct'] ?? null" :valor="$fuentes['cese']['gauge'] ?? null" :op="$opCese" /></div></article>
        <article class="dash-ring-card dash-ring-card--observatorio" data-ring="observatorio"><h2>Avance %<br>Nivel de cumplimiento</h2><div class="dash-ring-chart"><x-djibr.gauge :pct="$observatorio['avance_exacto'] ?? null" :valor="$observatorio['avance_mostrado'] ?? null" :op="$opInicio" /></div></article>
      </div>
    </section>
  </div>
    </div>
  </div>
  <dialog class="dash-immersive-dialog" id="dash-immersive-dialog" aria-label="Dashboard DJIBR a pantalla completa">
    <div class="dash-immersive-topbar"><span class="dash-immersive-brand">CUMPLIÓ / DJIBR · Vista inmersiva</span><button type="button" data-action="close-immersive" class="dash-immersive-close">Cerrar ×</button></div>
    <div class="dash-immersive-content" data-immersive-content></div>
  </dialog>
  <script type="application/json" class="dash-live-data">@json($dashboard, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
</main>
@endsection
