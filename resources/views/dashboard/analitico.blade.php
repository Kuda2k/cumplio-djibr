@extends('layouts.shell')
@push('cabecera')
<link rel="stylesheet" href="{{ asset('djibr/dashboard/dashboard-demo.css') }}?v=5714">
<link rel="stylesheet" href="{{ asset('djibr/dashboard/dashboard-historico.css') }}?v=5714">
<link rel="stylesheet" href="{{ asset('djibr/dashboard/dashboard-analitico.css') }}?v=20261114001453">
<script src="{{ asset('djibr/dashboard/dashboard-analitico.js') }}?v=2026111402" defer></script>
@endpush
@section('contenido')
<main class="djibr-dash-v3 djibr-dash-analitico" data-testid="dashboard-analitico" data-vista="{{ $vistaActiva }}" aria-label="Dashboard DJIBR {{ $vistaActiva }}">
 <div class="dash-shell-layout">
   @include('dashboard.partials.selector', ['vistaActiva' => $vistaActiva, 'anioActivo' => $anio])
   <div class="dash-shell-content">
     <div class="dash-toolbar dash-no-print"><span aria-hidden="true"></span><div class="dash-actions">
       <button type="button" class="dash-immersive-button" data-analitico-immersive>Pantalla completa</button>
       <button type="button" class="dash-pdf" data-analitico-print>Genera PDF</button>
       <a class="dash-return" href="{{ route('panel') }}">Regresar</a>
     </div></div>
     @if ($vistaActiva === '03')
       <header class="dash-head"><h1>Dashboard 03: Monitoreo omisos de presentación Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR) · {{ min($anios) }} - {{ max($anios) }}</h1></header>
     @else
       <header class="dash-head"><h1>Dashboard 04: Ranking de órganos y unidades orgánicas DJIBR · {{ $anio }}</h1></header>
     @endif
     @if ($vistaActiva === '04')
       <div class="dash-analytic-years dash-no-print" aria-label="Año seleccionado">
         @foreach ($anios as $periodo)
           <a href="{{ route('dashboard', ['vista' => $vistaActiva, 'anio' => $periodo]) }}" class="dash-year-pill {{ $anio === $periodo ? 'is-active' : '' }}" aria-current="{{ $anio === $periodo ? 'page' : 'false' }}">{{ $periodo }}</a>
         @endforeach
       </div>
     @endif
     @if ($vistaActiva === '03')
       <section class="dash-analytic-kpis" data-kpis aria-label="Indicadores de omisos"></section>
       <section class="dash-analytic-charts" aria-label="Análisis de omisos">
         <article class="dash-card dash-analytic-card"><h2>Gráfico 1 · No presentados (CGR) por oportunidad · Acumulado</h2><div data-chart="omisos-oportunidad"></div></article>
         <article class="dash-card dash-analytic-card"><h2>Gráfico 2 · Estados de las obligaciones · Acumulado</h2><div data-chart="estados"></div></article>
         <article class="dash-card dash-analytic-card"><h2>Gráfico 3 · Evolución anual de no presentados (CGR)</h2><div data-chart="omisos-historico"></div></article>
         <article class="dash-card dash-analytic-card"><h2>Gráfico 4 · Presentaciones oportunas y tardías por año</h2><div data-chart="presentaciones-historico"></div></article>
       </section>
       <div class="dash-analytic-note">Consolidado de todos los años habilitados. Los totales suman obligaciones por período y oportunidad; no son personas únicas. El estado «No presentado (CGR)» no acredita por sí solo omisión vencida ni equivale a pendiente dentro del plazo. Si una fuente anual no está disponible, los totales de períodos disponibles pueden quedar incompletos.</div>
     @elseif ($rankingDisponible)
       <div class="dash-ranking" data-ranking-content>
         <section class="dash-ranking-kpis" aria-label="Resumen de ranking DJIBR">
           <article><small>Órganos y unidades CORE</small><strong>{{ $ranking['cantidadOrganos'] }}</strong></article>
           <article><small>Con obligaciones</small><strong>{{ $ranking['conObligaciones'] }}</strong></article>
           <article><small>Total obligaciones</small><strong>{{ number_format($ranking['totales']['total'], 0, ',', '.') }}</strong></article>
           <article class="dash-ranking-kpi--pending"><small>Obligaciones sin asignación</small><strong>{{ number_format($ranking['sinAsignacion']['total'], 0, ',', '.') }}</strong></article>
         </section>
         <div class="dash-ranking-table-scroll">
           <table class="dash-ranking-table" aria-label="Ranking de órganos y unidades orgánicas DJIBR del año {{ $anio }}">
             <thead><tr>
               <th scope="col">Puesto</th><th scope="col">Órgano / Unidad Orgánica</th>
               <th scope="col" title="Presentadas dentro del plazo"><span class="dash-ranking-head-pill dash-ranking-head-pill--plazo">En plazo</span></th>
               <th scope="col"><span class="dash-ranking-head-pill dash-ranking-head-pill--tardia">Tardía</span></th>
               <th scope="col"><span class="dash-ranking-head-pill dash-ranking-head-pill--no-presentado">No presentado</span></th>
               <th scope="col" title="Observado, pendiente, enviado por presentar y otros estados"><span class="dash-ranking-head-pill dash-ranking-head-pill--otros">Otros</span></th>
               <th scope="col">Total</th>
             </tr></thead>
             <tbody>
               @foreach ($ranking['filas'] as $fila)
                 <tr>
                   <td class="dash-ranking-position">{{ $fila['posicion'] ?? '—' }}</td>
                   <th scope="row">{{ $fila['nombre'] }}</th>
                   <td>@if ((int) $fila['presentado'] > 0)<span class="dash-ranking-badge dash-ranking-badge--plazo">{{ $fila['presentado'] }}</span>@endif</td>
                   <td>@if ((int) $fila['tardia'] > 0)<span class="dash-ranking-badge dash-ranking-badge--tardia">{{ $fila['tardia'] }}</span>@endif</td>
                   <td>@if ((int) $fila['no_presentado'] > 0)<span class="dash-ranking-badge dash-ranking-badge--no-presentado">{{ $fila['no_presentado'] }}</span>@endif</td>
                   <td>@if ((int) $fila['otros'] > 0)<span class="dash-ranking-badge dash-ranking-badge--otros">{{ $fila['otros'] }}</span>@endif</td>
                   <td class="dash-ranking-total">{{ $fila['total'] }}</td>
                 </tr>
               @endforeach
               @if ($ranking['sinAsignacion']['total'] > 0)
               <tr class="dash-ranking-unassigned">
                 <td>—</td><th scope="row">Sin asignación</th>
                 <td>@if ((int) $ranking['sinAsignacion']['presentado'] > 0)<span class="dash-ranking-badge dash-ranking-badge--plazo">{{ $ranking['sinAsignacion']['presentado'] }}</span>@endif</td>
                 <td>@if ((int) $ranking['sinAsignacion']['tardia'] > 0)<span class="dash-ranking-badge dash-ranking-badge--tardia">{{ $ranking['sinAsignacion']['tardia'] }}</span>@endif</td>
                 <td>@if ((int) $ranking['sinAsignacion']['no_presentado'] > 0)<span class="dash-ranking-badge dash-ranking-badge--no-presentado">{{ $ranking['sinAsignacion']['no_presentado'] }}</span>@endif</td>
                 <td>@if ((int) $ranking['sinAsignacion']['otros'] > 0)<span class="dash-ranking-badge dash-ranking-badge--otros">{{ $ranking['sinAsignacion']['otros'] }}</span>@endif</td>
                 <td class="dash-ranking-total">{{ $ranking['sinAsignacion']['total'] }}</td>
               </tr>
               @endif
             </tbody>
             <tfoot><tr>
               <td>—</td><th scope="row">Total general</th>
               <td>@if ((int) $ranking['totales']['presentado'] > 0)<span class="dash-ranking-badge dash-ranking-badge--plazo">{{ $ranking['totales']['presentado'] }}</span>@endif</td>
               <td>@if ((int) $ranking['totales']['tardia'] > 0)<span class="dash-ranking-badge dash-ranking-badge--tardia">{{ $ranking['totales']['tardia'] }}</span>@endif</td>
               <td>@if ((int) $ranking['totales']['no_presentado'] > 0)<span class="dash-ranking-badge dash-ranking-badge--no-presentado">{{ $ranking['totales']['no_presentado'] }}</span>@endif</td>
               <td>@if ((int) $ranking['totales']['otros'] > 0)<span class="dash-ranking-badge dash-ranking-badge--otros">{{ $ranking['totales']['otros'] }}</span>@endif</td>
               <td class="dash-ranking-total">{{ $ranking['totales']['total'] }}</td>
             </tr></tfoot>
           </table>
         </div>
         @if ($ranking['noReconocidos'] > 0)
           <p class="dash-ranking-alert">{{ $ranking['noReconocidos'] }} obligaciones tienen un identificador de órgano no reconocido en el catálogo CORE actual y se agrupan en «Sin asignación».</p>
         @endif
       </div>
     @else
       <section class="dash-analytic-blocked" role="status">
         <h2>Ranking no disponible temporalmente</h2>
         <p>{{ $rankingMotivo }}</p>
       </section>
     @endif
     <div class="dash-analytic-source"><strong>Fuente:</strong> Reportes del sistema de Contraloría General de la República</div>
   </div>
 </div>
 <script type="application/json" id="dash-analitico-data">@json(['detalle'=>$detalle, 'anual'=>$anual], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
</main>
@endsection
