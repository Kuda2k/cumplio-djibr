<p class="pdf-linea" data-testid="pdf-linea">{{ $linea }}</p>

<table class="pdf-tabla">
    <thead>
        <tr>
            @foreach ($columnas as $columna)
                <th>{{ $columna['titulo'] }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @forelse ($filas as $fila)
            <tr>
                @foreach ($columnas as $columna)
                    @if ($columna['clave'] === 'organo')
                        <td>{{ $fila['organo']['organo'] }}<br>{{ $fila['organo']['cargo'] }}</td>
                    @else
                        <td class="pdf-tabla__{{ $columna['clave'] }}">{{ $fila[$columna['clave']] }}</td>
                    @endif
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($columnas) }}">No hay registros.</td></tr>
        @endforelse
    </tbody>
</table>
