@extends('layouts.shell')

@push('cabecera')
    @vite('resources/js/dashboard-charts.js')
@endpush

@section('contenido')
    @php
        $d = $dashboard;
        $pct = fn (?float $n) => \App\Djibr\Support\Numero::porcentaje($n);
        $pct2 = fn (?float $n) => \App\Djibr\Support\Numero::porcentaje($n, 2); // Observatorio: 2 decimales (70,67 %)
    @endphp



    <div class="djibr-pantalla" data-testid="pantalla-dashboard">
        <x-djibr.pantalla-cabecera titulo="Dashboard: Monitoreo Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR) Periodo {{ $d->anio }}" :anio="$d->anio">
            @if ($d->corte)
                <span class="djibr-pantalla__actualizado" data-testid="dashboard-actualizado">Actualizado al {{ \App\Djibr\Support\FechaEs::larga($d->corte) }}</span>
            @endif
            <form method="GET" action="{{ route('dashboard') }}" x-data="selectorPeriodo">
                <select name="anio" aria-label="Año" @change="enviar" data-testid="dashboard-anio">
                    @foreach ($d->anios as $a)
                        <option value="{{ $a }}" @selected($a === $d->anio)>{{ $a }}</option>
                    @endforeach
                </select>
            </form>
        </x-djibr.pantalla-cabecera>

        <div class="djibr-pantalla__cuerpo djibr-dashboard" data-testid="dashboard-cuerpo">
            {{-- 2. KPI --}}
            <section class="djibr-kpis" data-testid="dashboard-kpis">
                @foreach ($d->kpis as $kpi)
                    <div class="djibr-kpi">
                        <span class="djibr-kpi__titulo">{{ $kpi['titulo'] }}</span>
                        <span class="djibr-kpi__numero djibr-kpi__numero--{{ $loop->index }}">{{ $kpi['n'] }}</span>
                        <span class="djibr-kpi__pct">{{ $pct($kpi['pct']) }}</span>
                    </div>
                @endforeach
            </section>

            {{-- 3. Inicio | Periódica | Cese --}}
            <section class="djibr-seccion djibr-seccion--consolidado" data-testid="dashboard-consolidado">
                <h2>DJIBR Inicio | Periódica | Cese</h2>
                <div class="djibr-seccion__fila">
                    <div class="djibr-seccion__col">
                        <h3>Consolidado (#)</h3>
                        <table class="djibr-tabla djibr-tabla--compacta">
                            <thead><tr><th></th><th>Inicio</th><th>Periódica</th><th>Cese</th><th>Total</th></tr></thead>
                            <tbody>
                                @foreach ($d->consolidado['filas'] as $fila)
                                    <tr @class(['djibr-tabla__total' => $fila['etiqueta'] === 'Total'])>
                                        <td>{{ $fila['etiqueta'] }}</td><td>{{ $fila['inicio'] }}</td><td>{{ $fila['periodica'] }}</td><td>{{ $fila['cese'] }}</td><td>{{ $fila['total'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <h3>Consolidado (%)</h3>
                        <table class="djibr-tabla djibr-tabla--compacta">
                            <thead><tr><th></th><th>Inicio</th><th>Periódica</th><th>Cese</th><th>Total</th></tr></thead>
                            <tbody>
                                @foreach ($d->consolidado['pct'] as $fila)
                                    <tr @class(['djibr-tabla__total' => $fila['etiqueta'] === 'Total'])>
                                        <td>{{ $fila['etiqueta'] }}</td><td>{{ $pct($fila['inicio']) }}</td><td>{{ $pct($fila['periodica']) }}</td><td>{{ $pct($fila['cese']) }}</td><td>{{ $pct($fila['total']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="djibr-seccion__col djibr-seccion__col--grafico">
                        <h3>Gráfico N.° 2 · Estados por oportunidad</h3>
                        <div class="djibr-grafico"><canvas data-grafico="apiladas" data-testid="grafico-apiladas" aria-label="Estados por oportunidad"></canvas></div>
                    </div>
                    <div class="djibr-seccion__col djibr-seccion__col--angosta">
                        <h3>Gráfico N.° 3 · Distribución porcentual</h3>
                        <div class="djibr-grafico"><canvas data-grafico="dona" data-testid="grafico-dona" aria-label="Estados, total del año"></canvas></div>
                    </div>
                </div>
            </section>

            {{-- Tendencia anual: un registro por obligación de la carga vigente; vence según 15 días hábiles. --}}
            <section class="djibr-seccion djibr-seccion--tendencia" data-testid="dashboard-programacion-anual">
                <h2>Gráfico N.° 4: Tendencia de presentación de DJIBR · {{ $d->anio }}</h2>
                <p class="djibr-nota">Las barras corresponden al mes de presentación; la línea azul, al mes de vencimiento legal calculado con días hábiles y feriados.</p>
                <div class="djibr-grafico djibr-grafico--anual">
                    <canvas data-grafico="programacionAnual" data-testid="grafico-programacion-anual" aria-label="Presentaciones oportunas, tardías y programación mensual de enero a diciembre"></canvas>
                </div>
            </section>

            {{-- 6. Observatorio e ISCI --}}
            <section class="djibr-seccion djibr-seccion--observatorio" data-testid="dashboard-observatorio">
                <h2>Indicador para el Observatorio</h2>
                <div class="djibr-seccion__fila">
                    <div class="djibr-seccion__col">
                        <table class="djibr-tabla djibr-tabla--compacta" data-testid="tabla-observatorio">
                            <thead><tr><th></th><th>Avance %</th><th>Por avanzar %</th><th>Ponderación</th></tr></thead>
                            <tbody>
                                @foreach ($d->observatorio['filas'] as $fila)
                                    <tr><td>{{ $fila['etiqueta'] }}</td><td>{{ $pct2($fila['avance']) }}</td><td>{{ $pct2($fila['porAvanzar']) }}</td><td>{{ $fila['peso'] }}</td></tr>
                                @endforeach
                                <tr class="djibr-tabla__total" data-testid="observatorio-total">
                                    <td>Observatorio Anticorrupción CGR</td><td data-testid="observatorio-avance">{{ $pct2($d->observatorio['total']) }}</td><td>{{ $pct2($d->observatorio['total'] === null ? null : 100 - $d->observatorio['total']) }}</td><td>100 %</td>
                                </tr>
                            </tbody>
                        </table>
                        @if ($d->observatorio['faltan'] !== [])
                            <p class="djibr-nota" data-testid="observatorio-nota">{{ count($d->observatorio['faltan']) === 1 ? 'Falta' : 'Faltan' }} {{ \Illuminate\Support\Arr::join($d->observatorio['faltan'], ', ', ' y ') }} para calcularlo.</p>
                        @endif
                    </div>
                    <div class="djibr-seccion__col">
                        <h3>Evaluación ISCI – Pregunta 13</h3>
                        <p class="djibr-isci" data-testid="isci">
                            Sujetos obligados con DJIBR de Inicio registrada en {{ $d->anio }}: <strong>{{ $d->isci['registros'] }}</strong><br>
                            Presentación dentro del plazo (Inicio): <strong>{{ $pct($d->isci['pct']) }}</strong><br>
                            <span class="djibr-isci__resultado">{{ $d->isci['texto'] }}</span>
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <script type="application/json" id="djibr-dashboard-data">@json($d->graficos)</script>
@endsection
