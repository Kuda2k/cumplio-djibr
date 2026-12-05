{{-- F15: una tabla para Correctivo Inicio, Periódica y Cese; Cese añade Fecha de Cese, sin alterar los datos importados. --}}
@php
    $rotulosCorrectivo = [
        'id' => ['ID'],
        'nombre' => ['Nombres y Apellidos', '(Sujetos Obligados)'],
        'dni' => ['DNI'],
        'organo' => ['Órgano o Unidad Orgánica', '(Cargo)'],
        'inicio' => ['Inicio en el', 'Cargo'],
        'cese' => ['Fecha de', 'Cese'],
        'debio' => ['Debió', 'Presentar DJIBR'],
        'restantes' => ['Días hábiles restantes', 'Presentación DJIBR'],
        'retraso' => ['Días hábiles retraso', 'Presentación DJIBR'],
    ];
@endphp
<p class="pdf-linea" data-testid="pdf-linea">{{ $linea }}</p>
<table class="pdf-tabla pdf-tabla--correctivo-inicio">
    <thead>
        <tr>
            @foreach ($columnas as $columna)
                @php
                    $clave = $columna['clave'];
                    $rotulos = $rotulosCorrectivo[$clave] ?? [$columna['titulo']];
                @endphp
                <th scope="col" class="ci-col-ci-{{ $clave }}">
                    @foreach ($rotulos as $rotulo)
                        <span>{{ $rotulo }}</span>
                    @endforeach
                </th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse ($filas as $fila)
            <tr>
                @foreach ($columnas as $columna)
                    @php
                        $clave = $columna['clave'];
                    @endphp
                    @if ($clave === 'organo')
                        @php
                            $organo = $fila['organo'] ?? [];
                            $nombreOrgano = trim((string) ($organo['organo'] ?? ''));
                            $cargoOriginal = trim((string) ($organo['cargo'] ?? ''));
                            // F09: quitar solo parentesis exteriores existentes antes de representar UNO.
                            $cargoLimpio = trim($cargoOriginal, " \t\n\r\0\x0B()");
                            $sinOrgano = $nombreOrgano === '' || in_array($nombreOrgano, ['—', '–', '-'], true);
                            $sinCargo = $cargoLimpio === '' || in_array($cargoLimpio, ['—', '–', '-'], true);
                            $cargoVisible = $sinCargo ? '-' : mb_convert_case($cargoLimpio, MB_CASE_TITLE, 'UTF-8');
                        @endphp
                        <td class="ci-celda-organo">
                            <span>{{ $sinOrgano ? '-' : $nombreOrgano }}</span>
                            <span>{{ $sinCargo ? '-' : '(' . $cargoVisible . ')' }}</span>
                        </td>
                    @elseif ($clave === 'nombre')
                        <td class="ci-celda-nombre">{{ $fila['nombre'] ?? '-' }}</td>
                    @elseif ($clave === 'restantes')
                        @php
                            // REGLA UNICA DJIBR (Inicio y Periodica): el dia habil 15 conserva
                            // el valor numerico 0; desde el dia habil 16 la columna de
                            // restantes muestra '-', y la columna retraso empieza en -1.
                            // No se recalculan plazos en la vista; se respeta F12/F13.
                            $restantesValor = $fila['restantes'] ?? '-';
                            $retrasoValor = $fila['retraso'] ?? '-';
                            $hayRetraso = is_numeric($retrasoValor) && (int) $retrasoValor < 0;
                            $restantesMostrar = $hayRetraso ? '-' : (string) $restantesValor;
                        @endphp
                        <td class="ci-celda-restantes">{{ $restantesMostrar }}</td>
                    @elseif ($clave === 'retraso')
                        @php
                            // El retraso solo se muestra como negativo cuando corresponde.
                            $retrasoValor = $fila['retraso'] ?? '-';
                            $retrasoMostrar = is_numeric($retrasoValor) && (int) $retrasoValor < 0
                                ? (string) $retrasoValor : '-';
                        @endphp
                        <td class="ci-celda-retraso">{{ $retrasoMostrar }}</td>
                    @else
                        <td class="ci-celda-{{ $clave }}">{{ $fila[$clave] ?? '-' }}</td>
                    @endif
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($columnas) }}">No hay registros.</td></tr>
        @endforelse
    </tbody>
</table>
