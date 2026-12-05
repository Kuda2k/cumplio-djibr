@extends('reportes.layout-pdf')

@section('contenido')
    {{-- F09: homologado fielmente con ISCI Inicio: cinco columnas y clases originales. --}}
    <section class="isci-inicio-web-cabecera" aria-label="Encabezado Seguimiento DJIBR">
        <h1>{{ $titulo }}</h1>
        @if ($subtitulo)<h2>{{ $subtitulo }}</h2>@endif
    </section>
    <p class="pdf-linea pdf-linea--isci" data-testid="pdf-linea">{{ $linea }}</p>
    <table class="pdf-tabla pdf-tabla--isci-inicio">
        <thead>
            <tr>
                <th scope="col" class="isci-col-id"><span>ID</span></th>
                <th scope="col" class="isci-col-nombre"><span>Nombres y Apellidos</span></th>
                <th scope="col" class="isci-col-dni"><span>DNI</span></th>
                <th scope="col" class="isci-col-organo"><span>Órgano o Unidad Orgánica</span><span>(Cargo)</span></th>
                <th scope="col" class="isci-col-inicio"><span>{{ $tipo->oportunidad() === \App\Djibr\Calc\Oportunidad::CESE ? 'Fecha de Cese' : 'Fecha Inicio en el' }}</span>@if ($tipo->oportunidad() !== \App\Djibr\Calc\Oportunidad::CESE)<span>Cargo</span>@endif</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($filas as $fila)
                <tr>
                    <td>{{ $fila['id'] }}</td>
                    <td class="isci-celda-nombre">{{ $fila['nombre'] }}</td>
                    <td>{{ $fila['dni'] }}</td>
                    @php
                        $organo = $fila['organo'] ?? [];
                        $nombreOrgano = trim((string) ($organo['organo'] ?? ''));
                        $cargoOriginal = trim((string) ($organo['cargo'] ?? ''));
                        $cargoLimpio = trim($cargoOriginal, " \t\n\r\0\x0B()");
                        $sinOrgano = $nombreOrgano === '' || in_array($nombreOrgano, ['—', '–', '-'], true);
                        $sinCargo = $cargoLimpio === '' || in_array($cargoLimpio, ['—', '–', '-'], true);
                        $cargoVisible = $sinCargo ? '-' : mb_convert_case($cargoLimpio, MB_CASE_TITLE, 'UTF-8');
                    @endphp
                    <td class="isci-celda-organo">
                        <span>{{ $sinOrgano ? '-' : $nombreOrgano }}</span>
                        <span>{{ $sinCargo ? '-' : '(' . $cargoVisible . ')' }}</span>
                    </td>
                    <td>{{ $tipo->oportunidad() === \App\Djibr\Calc\Oportunidad::CESE ? ($fila['cese'] ?? '-') : ($fila['inicio'] ?? '-') }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No hay registros.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
