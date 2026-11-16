    @php
        $djiCtx = \App\Dji\Core\ContextoSesion::ctx();
        $djiDatos = $panel->entidad;
        $djiEstado = $panel->porEstado;
        $djiTotalEstados = $djiEstado->total();
        $djiEstados = [
            ['clave' => 'presentado', 'nombre' => 'Presentado', 'valor' => $djiEstado->n(\App\Dji\Calc\Estado::PRESENTADO)],
            ['clave' => 'tardia', 'nombre' => 'Presentación tardía', 'valor' => $djiEstado->n(\App\Dji\Calc\Estado::PRESENTACION_TARDIA)],
            ['clave' => 'no-presentado', 'nombre' => 'No presentado', 'valor' => $djiEstado->n(\App\Dji\Calc\Estado::NO_PRESENTADO)],
        ];
        // Logo desde ticket firmado por CORE, igual que GIA. El caché DJI queda como alternativa.
        $djiLogoFirmado = trim((string) ($djiCtx['entidad_logo_url'] ?? ''));
        $djiLogoHost = strtolower((string) (parse_url($djiLogoFirmado, PHP_URL_HOST) ?: ''));
        $djiLogoValido = str_starts_with($djiLogoFirmado, 'https://')
            && $djiLogoHost === (app()->environment('local') ? 'core.test' : (string) (parse_url((string) config('dji.core.portal_url'), PHP_URL_HOST) ?: ''));
        $djiLogo = $djiLogoValido ? $djiLogoFirmado : ($djiDatos->logoPropio ? route('logo', [], false) : null);
        $djiModeloNombre = trim((string) ($djiCtx['modelo_operativo_nombre'] ?? ''));
        $djiNombreOperador = trim((string) ($djiCtx['operador'] ?? $djiDatos->operador));
        $djiFilasInstitucion = [
            ['Entidad', $djiDatos->nombre],
            ['Titular', $djiDatos->titular],
            ['Funcionario Resp.', $djiDatos->funcionarioResponsable],
            ['Operador', $djiNombreOperador !== '' ? $djiNombreOperador : '—'],
        ];
        $djiMaxAnual = max([1, ...array_map(fn ($bloque) => (int) $bloque->total, $panel->bloques)]);
        $djiMaxEstado = max(1, ...array_map(fn ($e) => (int) $e['valor'], $djiEstados));
        // PanelService ya limita los bloques a 5 años habilitados. Ningún año de demostración se agrega aquí.
    @endphp
    <div class="dji-gia" data-dji-gia-root data-testid="dji-panel-embebido">
        <section class="dji-gia__institucion" aria-label="Información institucional y gráficos DJI">
            <div class="dji-gia__identidad">
                <dl class="dji-gia__datos">
                    @foreach($djiFilasInstitucion as $dato)
                        @php
                            [$campo, $valor] = $dato;
                        @endphp
                        <div class="dji-gia__dato"><dt>{{ $campo }}</dt><dd>{{ $valor !== '' ? $valor : '—' }}</dd></div>
                    @endforeach
                </dl>
            </div>

            <article class="dji-gia__chart dji-gia__chart--estados" aria-label="Gráfico 1: DJI por estado">
                <div class="dji-gia__chart-head"><div><span>Gráfico 1</span><strong>DJI por estado · {{ $panel->anio }}</strong></div><b>{{ $djiTotalEstados }}</b></div>
                <svg class="dji-gia__bar-chart dji-gia__bar-chart--estados" viewBox="0 0 670 218" width="100%" role="img" aria-label="Estados DJI y porcentajes del año {{ $panel->anio }}">
                    <defs>
                        <linearGradient id="dji-menu-verde" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#8cffbc"/><stop offset="22%" stop-color="#16de70"/><stop offset="57%" stop-color="#00bb55"/><stop offset="100%" stop-color="#008539"/></linearGradient>
                        <linearGradient id="dji-menu-ambar" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#ffe8a2"/><stop offset="24%" stop-color="#ffbe3c"/><stop offset="55%" stop-color="#f49a00"/><stop offset="100%" stop-color="#b96300"/></linearGradient>
                        <linearGradient id="dji-menu-rojo" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#ffc5bb"/><stop offset="24%" stop-color="#ff5654"/><stop offset="55%" stop-color="#e31b23"/><stop offset="100%" stop-color="#a40b17"/></linearGradient>
                        <linearGradient id="dji-menu-pie-shine" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffffff" stop-opacity=".52"/><stop offset=".48" stop-color="#ffffff" stop-opacity=".08"/><stop offset="1" stop-color="#03283b" stop-opacity=".24"/></linearGradient>
                        <filter id="dji-menu-pie-shadow" x="-25%" y="-25%" width="150%" height="160%"><feDropShadow dx="0" dy="4" stdDeviation="3" flood-color="#123d56" flood-opacity=".26"/></filter>
                    </defs>
                    @foreach($djiEstados as $i => $estado)
                        @php
                            $valor = (int) $estado['valor'];
                            $degradado = match ($estado['clave']) {'presentado' => 'dji-menu-verde', 'tardia' => 'dji-menu-ambar', default => 'dji-menu-rojo'};
                            $etiqueta = match ($estado['clave']) {'tardia' => 'Tardía', 'no-presentado' => 'No presentado', default => 'Presentado'};
                            $y = 43 + $i * 67;
                            $ancho = round(215 * $valor / $djiMaxEstado, 2);
                        @endphp
                        <text x="10" y="{{ $y + 7 }}" font-size="16" fill="#163d59">{{ $etiqueta }}</text>
                        <rect x="174" y="{{ $y - 15 }}" width="215" height="29" fill="#e8eff4" rx="6" />
                        @if($valor > 0)
                            <rect x="174" y="{{ $y - 15 }}" width="{{ $ancho }}" height="29" fill="url(#{{ $degradado }})" rx="5" />
                            <rect x="177" y="{{ $y - 12 }}" width="{{ max(0, $ancho - 6) }}" height="7" fill="#ffffff" opacity=".4" rx="3" />
                        @endif
                        <text x="{{ min(407, 181 + $ancho) }}" y="{{ $y + 7 }}" font-size="16" fill="#173d58">{{ $valor }}</text>
                    @endforeach
                    @php
                        $centroX = 530;
                        $centroY = 108;
                        $radio = 78;
                        $anguloAcumulado = -90.0;
                    @endphp
                    <circle cx="{{ $centroX }}" cy="{{ $centroY }}" r="{{ $radio }}" fill="#e8edf1" filter="url(#dji-menu-pie-shadow)"/>
                    @foreach($djiEstados as $estado)
                        @php
                            $valor = (int) $estado['valor'];
                            $fraccion = $djiTotalEstados > 0 ? $valor / $djiTotalEstados : 0;
                            $anguloFin = $anguloAcumulado + 360 * $fraccion;
                            $anguloMedio = $anguloAcumulado + 180 * $fraccion;
                            $degradado = match ($estado['clave']) {'presentado' => 'dji-menu-verde', 'tardia' => 'dji-menu-ambar', default => 'dji-menu-rojo'};
                            $color = match ($estado['clave']) {'presentado' => '#008b43', 'tardia' => '#b56d00', default => '#b91c24'};
                            $xInicio = $centroX + $radio * cos(deg2rad($anguloAcumulado));
                            $yInicio = $centroY + $radio * sin(deg2rad($anguloAcumulado));
                            $xFin = $centroX + $radio * cos(deg2rad($anguloFin));
                            $yFin = $centroY + $radio * sin(deg2rad($anguloFin));
                            $arcoGrande = $fraccion > 0.5 ? 1 : 0;
                            $esCompleto = $fraccion >= 0.999999;
                            $etiquetaY = match ($estado['clave']) {'presentado' => 189, 'tardia' => 113, default => 33};
                            $puntoX = $centroX + $radio * 0.82 * cos(deg2rad($anguloMedio));
                            $puntoY = $centroY + $radio * 0.82 * sin(deg2rad($anguloMedio));
                            $porcentaje = $djiTotalEstados > 0 ? round($fraccion * 100) : 0;
                            $anguloAcumulado = $anguloFin;
                        @endphp
                        @if($fraccion > 0)
                            @if($esCompleto)
                                <circle cx="{{ $centroX }}" cy="{{ $centroY }}" r="{{ $radio }}" fill="url(#{{ $degradado }})"/>
                            @else
                                <path d="M {{ $centroX }} {{ $centroY }} L {{ round($xInicio, 3) }} {{ round($yInicio, 3) }} A {{ $radio }} {{ $radio }} 0 {{ $arcoGrande }} 1 {{ round($xFin, 3) }} {{ round($yFin, 3) }} Z" fill="url(#{{ $degradado }})" stroke="#ffffff" stroke-width="1" />
                            @endif
                            <path d="M {{ round($puntoX, 2) }} {{ round($puntoY, 2) }} L 619 {{ $etiquetaY - 5 }}" stroke="{{ $color }}" stroke-width="1.3" fill="none" />
                        @endif
                        <text x="625" y="{{ $etiquetaY }}" font-size="17" font-weight="400" fill="{{ $color }}">{{ $porcentaje }}%</text>
                    @endforeach
                    <circle cx="{{ $centroX }}" cy="{{ $centroY }}" r="{{ $radio }}" fill="url(#dji-menu-pie-shine)" pointer-events="none" />
                </svg>
            </article>

            <article class="dji-gia__chart dji-gia__chart--anual" aria-label="Gráfico 2: Registros DJI por año">
                <div class="dji-gia__chart-head"><div><span>Gráfico 2</span><strong>Registros DJI por año</strong></div><b>{{ $panel->totalRegistros }}</b></div>
                <svg class="dji-gia__bar-chart" viewBox="0 0 360 148" role="img" aria-label="Registros DJI por años habilitados">
                    <defs><linearGradient id="dji-menu-anual-premium" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#a4eaff"/><stop offset="20%" stop-color="#42c7ea"/><stop offset="55%" stop-color="#168fbf"/><stop offset="100%" stop-color="#08628d"/></linearGradient></defs>
                    <line x1="36" y1="119" x2="324" y2="119" class="dji-gia__chart-axis" />
                    @foreach($panel->bloques as $i => $bloque)
                        @php
                            $barHeight = (int) round(89 * $bloque->total / $djiMaxAnual);
                            $cantidadBarras = max(1, count($panel->bloques));
                            $paso = 288 / $cantidadBarras;
                            $barX = 36 + $paso * ($i + 0.5) - 17;
                        @endphp
                        <rect class="dji-gia__chart-bar" x="{{ $barX }}" y="{{ 119 - $barHeight }}" width="34" height="{{ $barHeight }}" rx="3" fill="url(#dji-menu-anual-premium)" />
                        @if($barHeight >= 12)
                            <rect x="{{ $barX + 3 }}" y="{{ 122 - $barHeight }}" width="28" height="{{ min(5, $barHeight - 5) }}" rx="2" fill="#ffffff" opacity=".33" />
                        @endif
                        <text class="dji-gia__chart-number" x="{{ $barX + 17 }}" y="{{ max(15, 114 - $barHeight) }}" text-anchor="middle">{{ $bloque->total }}</text>
                        <text class="dji-gia__chart-caption" x="{{ $barX + 17 }}" y="137" text-anchor="middle">{{ $bloque->anio }}</text>
                    @endforeach
                </svg>
            </article>

            {{-- Accesos funcionales DJI, dentro del contenido embebido de CORE. --}}
            <nav class="dji-gia__accesos" aria-label="Accesos a gestión de Data y Dashboard DJI">
                <a class="dji-gia__acceso" href="https://core.cumplio.pe/entidad/sistema/dji" target="_top" title="Inicio DJI" aria-label="Volver al inicio DJI" data-testid="dji-acceso-inicio">
                    <img src="{{ asset('dji/portal-estandar/img/inicio.png') }}" alt="" loading="eager" />
                </a>
                <a class="dji-gia__acceso" href="{{ route('data', [], false) }}" title="Cargar reportes Excel en Gestión de Data" aria-label="Abrir Gestión de Data para cargar reportes Excel" data-testid="dji-acceso-data">
                    <img src="{{ asset('dji/portal-estandar/img/dji-cargar-excel.png') }}" alt="" loading="eager" />
                </a>
                <a class="dji-gia__acceso" href="{{ route('dashboard', [], false) }}" title="Ver Dashboard DJI" aria-label="Abrir Dashboard DJI" data-testid="dji-acceso-dashboard">
                    <img src="{{ asset('dji/portal-estandar/img/dji-dashboard.png') }}" alt="" loading="eager" />
                </a>
            </nav>

            <div class="dji-gia__escudo" aria-label="Identidad visual de la entidad">
                @if($djiLogo)
                    <img src="{{ $djiLogo }}" alt="Logo institucional de {{ $djiDatos->nombre }}" loading="eager" referrerpolicy="no-referrer" />
                @else
                    <div class="dji-gia__escudo-pendiente" role="img" aria-label="Logo institucional no disponible">Logo institucional no disponible</div>
                @endif
            </div>
        </section>

