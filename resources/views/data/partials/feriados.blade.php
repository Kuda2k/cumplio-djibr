<div x-data="formularioFeriado" data-accion="{{ route('feriados.store', [], false) }}">
    <p class="dji-nota">Los feriados se usan para calcular los plazos en días hábiles.</p>

    @if ($data->puede->operar)
        <form class="dji-filtros dji-filtros--feriado" method="POST" :action="accion" data-testid="form-feriado">
            @csrf
            <input type="hidden" name="_method" :value="metodo">

            <label>Fecha
                <input type="date" name="fecha" x-model="fecha" required data-testid="feriado-fecha">
            </label>
            <label>Tipo
                <select name="tipo" x-model="tipo" data-testid="feriado-tipo">
                    @foreach (['Nacional', 'Sector Público'] as $tipo)
                        <option value="{{ $tipo }}">{{ $tipo }}</option>
                    @endforeach
                </select>
            </label>
            <label>Motivo
                <input type="text" name="motivo" x-model="motivo" maxlength="120" required data-testid="feriado-motivo">
            </label>
            <button type="submit" class="dji-boton dji-boton--primario" x-text="textoBoton">Agregar</button>
            <button type="button" class="dji-boton" x-show="editando" x-cloak @click="cancelar">Cancelar</button>
        </form>
    @endif

    @php
        $orden = request('orden') === 'desc' ? 'desc' : 'asc';
        $feriadosOrdenados = collect($data->feriados)->sortBy(fn ($f) => $f->fecha->format('Y-m-d'), SORT_REGULAR, $orden === 'desc')->values();
    @endphp
    <table class="dji-tabla dji-tabla--feriados" data-testid="tabla-feriados">
        <thead><tr><th>ID</th><th>Fecha</th><th>Tipo</th><th>Motivo</th>
            <th>Acciones</th>
        </tr></thead>
        <tbody>
            @forelse ($feriadosOrdenados as $feriado)
                <tr><td>{{ $loop->iteration }}</td>
                    <td>{{ \App\Dji\Support\FechaEs::corta($feriado->fecha) }}</td>
                    <td>{{ $feriado->tipo }}</td><td>{{ $feriado->motivo }}</td>
                    <td class="dji-tabla__acciones">
                        <a class="dji-icon-action dji-orden-accion" href="{{ route('data', ['anio' => $data->anio, 'tab' => 'feriados', 'orden' => 'asc'], false) }}" title="Ordenar fechas ascendente" aria-label="Ordenar fechas ascendente"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5m-6 6 6-6 6 6"/></svg></a>
                        <a class="dji-icon-action dji-orden-accion" href="{{ route('data', ['anio' => $data->anio, 'tab' => 'feriados', 'orden' => 'desc'], false) }}" title="Ordenar fechas descendente" aria-label="Ordenar fechas descendente"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14m-6-6 6 6 6-6"/></svg></a>
                        @if ($feriado->editable && $feriado->id)
                            <button type="button" class="dji-icon-action" title="Editar" aria-label="Editar feriado" data-id="{{ $feriado->id }}" data-fecha="{{ $feriado->fecha->format('Y-m-d') }}" data-tipo="{{ $feriado->tipo }}" data-motivo="{{ $feriado->motivo }}" @click="editar"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20h4L20 8l-4-4L4 16z"/></svg></button>
                            <form class="dji-en-linea" method="POST" action="{{ route('feriados.destroy', $feriado->id, false) }}" x-data="confirmarEnvio" data-mensaje="¿Eliminar el feriado?" @submit="confirmar">
                                @csrf @method('DELETE')
                                <button type="submit" class="dji-icon-action dji-icon-action--danger" title="Eliminar" aria-label="Eliminar feriado"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v6m4-6v6"/></svg></button>
                            </form>
                        @else
                            <button type="button" class="dji-icon-action" disabled title="Edición no disponible" aria-label="Edición no disponible">-</button>
                            <button type="button" class="dji-icon-action" disabled title="Eliminación no disponible" aria-label="Eliminación no disponible">-</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="dji-tabla__vacio">No hay feriados registrados en {{ $data->anio }}.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
