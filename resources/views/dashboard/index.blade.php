@extends('layouts.shell')

@push('cabecera')
    @vite('resources/js/dashboard-charts.js')
@endpush

@section('contenido')
    @php
        $d = $dashboard;
        $pct = fn (?float $n) => \App\Dji\Support\Numero::porcentaje($n);
        $pct2 = fn (?float $n) => \App\Dji\Support\Numero::porcentaje($n, 2); // Observatorio: 2 decimales (70,67 %)
    @endphp



    <div class="dji-pantalla" data-testid="pantalla-dashboard">
        <x-dji.pantalla-cabecera titulo="Dashboard: Monitoreo Declaración Jurada de Intereses (DJI) Periodo {{ $d->anio }}" :anio="$d->anio">
            @if ($d->corte)
                <span class="dji-pantalla__actualizado" data-testid="dashboard-actualizado">Actualizado al {{ \App\Dji\Support\FechaEs::larga($d->corte) }}</span>
            @endif
            <form method="GET" action="{{ route('dashboard') }}" x-data="selectorPeriodo">
                <select name="anio" aria-label="Año" @change="enviar" data-testid="dashboard-anio">
                    @foreach ($d->anios as $a)
                        <option value="{{ $a }}" @selected($a === $d->anio)>{{ $a }}</option>
                    @endforeach
                </select>
            </form>
        </x-dji.pantalla-cabecera>

        <div class="dji-pantalla__cuerpo dji-dashboard" data-testid="dashboard-cuerpo">
            {{-- 2. KPI --}}
            <section class="dji-kpis" data-testid="dashboard-kpis">
                @foreach ($d->kpis as $kpi)
                    <div class="dji-kpi">
                        <span class="dji-kpi__titulo">{{ $kpi['titulo'] }}</span>
                        <span class="dji-kpi__numero dji-kpi__numero--{{ $loop->index }}">{{ $kpi['n'] }}</span>
                        <span class="dji-kpi__pct">{{ $pct($kpi['pct']) }}</span>
                    </div>
                @endforeach
            </section>

            {{-- 3. Inicio | Periódica | Cese --}}
            <section class="dji-seccion dji-seccion--consolidado" data-testid="dashboard-consolidado">
                <h2>DJI Inicio | Periódica | Cese</h2>
                <div class="dji-seccion__fila">
                    <div class="dji-seccion__col">
                        <h3>Consolidado (#)</h3>
                        <table class="dji-tabla dji-tabla--compacta">
                            <thead><tr><th></th><th>Inicio</th><th>Periódica</th><th>Cese</th><th>Total</th></tr></thead>
                            <tbody>
                                @foreach ($d->consolidado['filas'] as $fila)
                                    <tr @class(['dji-tabla__total' => $fila['etiqueta'] === 'Total'])>
                                        <td>{{ $fila['etiqueta'] }}</td><td>{{ $fila['inicio'] }}</td><td>{{ $fila['periodica'] }}</td><td>{{ $fila['cese'] }}</td><td>{{ $fila['total'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <h3>Consolidado (%)</h3>
                        <table class="dji-tabla dji-tabla--compacta">
                            <thead><tr><th></th><th>Inicio</th><th>Periódica</th><th>Cese</th><th>Total</th></tr></thead>
                            <tbody>
                                @foreach ($d->consolidado['pct'] as $fila)
                                    <tr @class(['dji-tabla__total' => $fila['etiqueta'] === 'Total'])>
                                        <td>{{ $fila['etiqueta'] }}</td><td>{{ $pct($fila['inicio']) }}</td><td>{{ $pct($fila['periodica']) }}</td><td>{{ $pct($fila['cese']) }}</td><td>{{ $pct($fila['total']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="dji-seccion__col dji-seccion__col--grafico">
                        <h3>Gráfico N.° 2 · Estados por oportunidad</h3>
                        <div class="dji-grafico"><canvas data-grafico="apiladas" data-testid="grafico-apiladas" aria-label="Estados por oportunidad"></canvas></div>
                    </div>
                    <div class="dji-seccion__col dji-seccion__col--angosta">
                        <h3>Gráfico N.° 3 · Distribución porcentual</h3>
                        <div class="dji-grafico"><canvas data-grafico="dona" data-testid="grafico-dona" aria-label="Estados, total del año"></canvas></div>
                    </div>
                </div>
            </section>

            {{-- Tendencia anual: un registro por obligación de la carga vigente; vence según 15 días hábiles. --}}
            <section class="dji-seccion dji-seccion--tendencia" data-testid="dashboard-programacion-anual">
                <h2>Gráfico N.° 4: Tendencia de presentación de DJI · {{ $d->anio }}</h2>
                <p class="dji-nota">Las barras corresponden al mes de presentación; la línea azul, al mes de vencimiento legal calculado con días hábiles y feriados.</p>
                <div class="dji-grafico dji-grafico--anual">
                    <canvas data-grafico="programacionAnual" data-testid="grafico-programacion-anual" aria-label="Presentaciones oportunas, tardías y programación mensual de enero a diciembre"></canvas>
                </div>
            </section>

            {{-- 6. Observatorio e ISCI --}}
            <section class="dji-seccion dji-seccion--observatorio" data-testid="dashboard-observatorio">
                <h2>Indicador para el Observatorio</h2>
                <div class="dji-seccion__fila">
                    <div class="dji-seccion__col">
                        <table class="dji-tabla dji-tabla--compacta" data-testid="tabla-observatorio">
                            <thead><tr><th></th><th>Avance %</th><th>Por avanzar %</th><th>Ponderación</th></tr></thead>
                            <tbody>
                                @foreach ($d->observatorio['filas'] as $fila)
                                    <tr><td>{{ $fila['etiqueta'] }}</td><td>{{ $pct2($fila['avance']) }}</td><td>{{ $pct2($fila['porAvanzar']) }}</td><td>{{ $fila['peso'] }}</td></tr>
                                @endforeach
                                <tr class="dji-tabla__total" data-testid="observatorio-total">
                                    <td>Observatorio Anticorrupción CGR</td><td data-testid="observatorio-avance">{{ $pct2($d->observatorio['total']) }}</td><td>{{ $pct2($d->observatorio['total'] === null ? null : 100 - $d->observatorio['total']) }}</td><td>100 %</td>
                                </tr>
                            </tbody>
                        </table>
                        @if ($d->observatorio['faltan'] !== [])
                            <p class="dji-nota" data-testid="observatorio-nota">{{ count($d->observatorio['faltan']) === 1 ? 'Falta' : 'Faltan' }} {{ \Illuminate\Support\Arr::join($d->observatorio['faltan'], ', ', ' y ') }} para calcularlo.</p>
                        @endif
                    </div>
                    <div class="dji-seccion__col">
                        <h3>Evaluación ISCI – Pregunta 13</h3>
                        <p class="dji-isci" data-testid="isci">
                            Sujetos obligados con DJI de Inicio registrada en {{ $d->anio }}: <strong>{{ $d->isci['registros'] }}</strong><br>
                            Presentación dentro del plazo (Inicio): <strong>{{ $pct($d->isci['pct']) }}</strong><br>
                            <span class="dji-isci__resultado">{{ $d->isci['texto'] }}</span>
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <script type="application/json" id="dji-dashboard-data">@json($d->graficos)</script>
@endsection
