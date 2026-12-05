@extends('layouts.shell')
@push('cabecera')
<link rel="stylesheet" href="{{ asset('djibr/dashboard/dashboard-demo.css') }}?v=5713">
<link rel="stylesheet" href="{{ asset('djibr/dashboard/dashboard-historico.css') }}?v=5713">
<script src="{{ asset('djibr/dashboard/dashboard-historico.js') }}?v=5713" defer></script>
@endpush
@section('contenido')
<main class="djibr-dash-v3 djibr-dash-historico" data-testid="dashboard-historico" aria-label="Dashboard DJIBR de tendencias históricas">
  <div class="dash-shell-layout">
    @include('dashboard.partials.selector', ['vistaActiva' => '02'])
    <div class="dash-shell-content">
      <div class="dash-toolbar dash-no-print">
<span aria-hidden="true"></span>
        <div class="dash-actions">
          <button type="button" class="dash-immersive-button" data-historico-immersive>Pantalla completa</button>
          <button type="button" class="dash-pdf" data-historico-print>Genera PDF</button>
          <a class="dash-return" href="{{ route('panel') }}">Regresar</a>
        </div>
      </div>
      @php
        $aniosHistorico = collect($historico)->pluck('anio')->filter()->map(fn($v) => (int) $v)->sort()->values();
        $rangoHistorico = $aniosHistorico->isNotEmpty() ? ($aniosHistorico->first() . ' - ' . $aniosHistorico->last()) : 'Sin períodos';
      @endphp
      <header class="dash-head"><h1>Dashboard 02: Monitoreo cumplimiento presentación Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR) · {{ $rangoHistorico }}</h1></header>
      <section class="dash-history-grid" aria-label="Cuatro tendencias anuales de cumplimiento">
        @foreach ([
          ['key'=>'cumplimiento','name'=>'Cumplimiento consolidado'],
          ['key'=>'inicio','name'=>'Cumplimiento presentación DJIBR Inicio'],
          ['key'=>'periodica','name'=>'Cumplimiento presentación DJIBR Periódica'],
          ['key'=>'cese','name'=>'Cumplimiento presentación DJIBR Cese'],
        ] as $i => $grafico)
          <article class="dash-card dash-history-card" data-history-chart="{{ $grafico['key'] }}">
            <h2>Gráfico {{ $i+1 }} · {{ $grafico['name'] }} (%)</h2>
            <div class="dash-dual-legend" aria-label="Leyenda de tendencias">
              <span class="dash-dual-legend-oportuno"><i aria-hidden="true"></i>Dentro del plazo</span>
              <span class="dash-dual-legend-total"><i aria-hidden="true"></i>Total presentado (en plazo + tardía)</span>
            </div>
            <div class="dash-history-plot" role="img" aria-label="Tendencia anual {{ $grafico['name'] }}"></div>
          </article>
        @endforeach
      </section>
      <div class="dash-history-source" aria-label="Fuente y leyenda del Dashboard 02">
        <div class="dash-history-source-line"><strong>Fuente:</strong> Reportes del sistema de Contraloría General de la República</div>
        <div class="dash-history-source-line"><strong>Leyenda:</strong></div>
        <div class="dash-history-source-line dash-history-legend-item">– Tendencias calculadas respecto al universo real: dentro del plazo y total presentado (dentro + fuera de plazo).</div>
        <div class="dash-history-source-line dash-history-legend-item">– Cumplimiento consolidado = 34 % Inicio + 33 % Periódica + 33 % Cese. Dos decimales; «Sin datos» no equivale a 0 %.</div>
      </div>

    </div>
  </div>
  <script type="application/json" id="dash-historico-data">@json($historico, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
</main>
@endsection
