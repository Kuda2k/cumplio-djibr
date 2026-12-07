@extends('layouts.shell')

@section('contenido')
    @php
        $fecha = static fn (?string $valor): string => $valor === null ? '—' : \Carbon\CarbonImmutable::parse($valor)->format('d/m/Y');
    @endphp
    <div class="djibr-pantalla">
        <div class="djibr-pantalla__cuerpo">
            <a class="djibr-volver" href="{{ route('data', ['anio' => $anio, 'tab' => 'cargas'], false) }}">Volver a Cargas</a>
            <h1>Padrón de declarantes</h1>
            <p class="djibr-nota">El año se toma de la fecha de registro en el sistema (columna H).</p>
            <form method="GET" action="{{ route('padron.index', [], false) }}">
                <label>Año
                    <select name="anio">
                        @foreach ($anios as $disponible)
                            <option value="{{ $disponible }}" @selected($anio === $disponible)>{{ $disponible }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="djibr-volver">Consultar</button>
            </form>

            @if (session('mensaje'))
                <p class="djibr-nota djibr-nota--ok" role="status">{{ session('mensaje') }}</p>
            @endif
            @foreach ($errors->all() as $error)
                <p class="djibr-nota djibr-nota--error" role="alert">{{ $error }}</p>
            @endforeach
            @if ($puedeCargar)
                <form method="POST" action="{{ route('padron.store', [], false) }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="anio" value="{{ $anio }}">
                    <label>Fecha de corte <input type="date" name="fecha_corte" value="{{ old('fecha_corte') }}" required></label>
                    <label>Reporte de Declarantes <input type="file" name="archivo" accept=".xlsx" required></label>
                    <button type="submit" class="djibr-volver">Cargar padrón de {{ $anio }}</button>
                </form>
            @endif

            @if ($padron)
                <p class="djibr-nota">Corte {{ $fecha($padron->fecha_corte) }} · {{ $registros->total() }} registros de {{ $anio }} · {{ $padron->excluidas }} filas de otros años excluidas.</p>
                <p class="djibr-nota">Los plazos usan las fechas del cargo y el calendario de DJIBR. El padrón no incluye el estado de presentación.</p>
                <table class="djibr-tabla">
                    <caption>Padrón de {{ $anio }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">Documento</th><th scope="col">Declarante</th><th scope="col">Cargo</th>
                            <th scope="col">Registro</th><th scope="col">Inicio de cargo</th><th scope="col">Cese de cargo</th>
                            <th scope="col">Plazo de inicio</th><th scope="col">Plazo periódico</th><th scope="col">Plazo de cese</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($registros as $fila)
                            <tr>
                                <td>{{ $fila['documento'] }}</td><td>{{ $fila['nombre'] }}</td><td>{{ $fila['cargo'] }}</td>
                                <td>{{ $fecha($fila['fecha_registro']) }}</td><td>{{ $fecha($fila['fecha_inicio']) }}</td><td>{{ $fecha($fila['fecha_cese']) }}</td>
                                <td>{{ $fecha($fila['plazos']['INICIO']) }}</td><td>{{ $fecha($fila['plazos']['PERIODICA']) }}</td><td>{{ $fecha($fila['plazos']['CESE']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                {{ $registros->links() }}
            @else
                <p class="djibr-nota">Aún no hay padrón para {{ $anio }}.</p>
            @endif
        </div>
    </div>
@endsection
