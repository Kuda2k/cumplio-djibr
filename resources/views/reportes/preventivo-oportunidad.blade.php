@extends('reportes.layout-pdf')

@section('contenido')
    {{-- Mismo componente de filtros existente en Periódica; cada oportunidad conserva sus fechas propias. --}}
    @include('reportes.parciales.preventivo-filtros-compartidos')
    <p class="pdf-linea preventivo-periodica-total">{{ $linea }}</p>
    <table class="pdf-tabla pdf-tabla--preventivo-periodica" data-djibr-preventivo>
        <thead>
            <tr class="preventivo-fecha-agrupada">
                <th rowspan="2" scope="col">ID</th>
                <th rowspan="2" scope="col">Nombres y Apellidos<br>(Sujetos Obligados)</th>
                @unless($sinDni ?? false)<th rowspan="2" scope="col">DNI</th>@endunless
                <th rowspan="2" scope="col">Órgano o Unidad Orgánica<br>(Cargo)</th>
                <th colspan="2" scope="colgroup" class="prev-col-fecha">F e c h a</th>
                <th rowspan="2" scope="col" class="prev-col-estado">Estado DJIBR</th>
            </tr>
            <tr class="preventivo-fecha-subcolumnas">
                <th scope="col" class="prev-col-inicio">{{ $tipo->oportunidad() === \App\Djibr\Calc\Oportunidad::INICIO ? 'Inicio en el Cargo' : 'Fecha de Cese' }}</th>
                <th scope="col" class="prev-col-plazo">Plazo Máximo<br>(15 días hábiles)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($filas as $fila)
                <tr>
                    <td>{{ $fila['id'] }}</td>
                    <td class="prev-celda-nombre">{{ $fila['nombre'] }}</td>
                    @unless($sinDni ?? false)<td>{{ $fila['dni'] }}</td>@endunless
                    <td class="prev-celda-organo">
                        {{ str_replace(['—', '–'], '-', \App\Djibr\Support\NombrePropio::formatear((string) ($fila['organo']['organo'] ?? '-'))) }}
                        <span>({{ \App\Djibr\Support\NombrePropio::formatear(trim((string) ($fila['organo']['cargo'] ?? '-'), ' ()')) }})</span>
                    </td>
                    <td>{{ $fila['base'] }}</td>
                    <td>{{ $fila['plazo'] }}</td>
                    <td><span class="prev-estado prev-estado--{{ strtolower($fila['estado_codigo']) }}">{{ $fila['estado'] }}</span></td>
                </tr>
            @empty
                <tr><td colspan="{{ ($sinDni ?? false) ? 6 : 7 }}">No hay sujetos obligados para los filtros seleccionados.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
