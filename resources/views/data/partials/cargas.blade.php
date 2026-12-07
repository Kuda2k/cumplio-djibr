@php
    $meses = \App\Djibr\Support\FechaEs::MESES;
    $ultima = $data->ultima;
    $conAcciones = $data->puede->operar || $data->puede->eliminar;
@endphp
<div class="djibr-cargas"
     x-data="modalCarga"
     data-anio="{{ $data->anio }}"
     data-meses="{{ implode(',', $meses) }}"
     data-meses-con-carga="{{ implode(',', $data->mesesConCarga) }}"
     data-mes-hoy="{{ now()->month }}"
     data-accion="{{ route('cargas.store', [], false) }}"
     data-abierto="{{ $data->resultado ? '1' : '0' }}"
     data-resultado="{{ $data->resultado?->resumen ? 'resumen' : ($data->resultado?->errores ? 'errores' : '') }}">

    <p class="djibr-nota" data-testid="cargas-ultima">
        @if ($ultima)
            Última carga del año: <strong>{{ $meses[$ultima->mes] }}</strong> — corte {{ \App\Djibr\Support\FechaEs::cortaConHora($ultima->corte) }}. Es la que usa el Panel.
        @else
            Aún no hay cargas en {{ $data->anio }}.
        @endif
    </p>

    <p class="djibr-nota">
        <a class="djibr-volver" href="{{ route('padron.index', ['anio' => $data->anio], false) }}">Padrón de declarantes</a>
    </p>

    <table class="djibr-tabla djibr-tabla--cargas" data-testid="tabla-cargas">
        <thead><tr>
            <th>ID</th><th>Mes</th><th>Fecha de corte<br>de Información</th>
            <th>Fecha de registro<br>de Información</th><th>Registros</th><th>Acciones</th>
        </tr></thead>
        <tbody>
            @foreach ($data->meses as $fila)
                @php($carga = $fila['carga'])
                <tr data-testid="cargas-fila-{{ $fila['mes'] }}">
                    <td>{{ $fila['mes'] }}</td>
                    <td>{{ $meses[$fila['mes']] }}</td>
                    <td>@if ($carga)<time class="djibr-fecha-hora" datetime="{{ $carga->corte->format('c') }}"><span>{{ $carga->corte->format('d/m/Y') }}</span><span>{{ $carga->corte->format('h:i a') }}</span></time>@else - @endif</td>
                    <td>@if ($carga)<time class="djibr-fecha-hora" datetime="{{ $carga->fechaCarga->format('c') }}"><span>{{ $carga->fechaCarga->format('d/m/Y') }}</span><span>{{ $carga->fechaCarga->format('h:i a') }}</span></time>@else - @endif</td>
                    <td>{{ $carga?->registros ?? 0 }}</td>
                    <td class="djibr-tabla__acciones">
                        @if (! $carga && $data->puede->operar)
                            <button type="button" class="djibr-icon-action" title="Cargar" aria-label="Cargar reporte de {{ $meses[$fila['mes']] }}" data-mes="{{ $fila['mes'] }}" data-testid="btn-cargar-{{ $fila['mes'] }}" @click="abrirCargar"><span aria-hidden="true"><svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m-5 5 5-5 5 5M4 16v4h16v-4"/></svg></span></button>
                        @endif
                        @if ($carga)
                            <a class="djibr-icon-action" href="{{ route('cargas.archivo', $carga->id, false) }}" title="Descargar" aria-label="Descargar archivo de {{ $meses[$fila['mes']] }}" data-testid="btn-descargar-{{ $carga->id }}"><span aria-hidden="true"><svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4v12m-5-5 5 5 5-5M4 17v3h16v-3"/></svg></span></a>
                        @endif
                        @if ($carga)
                            <a class="djibr-icon-action djibr-icon-action--validacion" href="#validacion-carga-{{ $carga->id }}" title="Validación" aria-label="Ver validación de {{ $meses[$fila['mes']] }}" data-testid="btn-validacion-{{ $carga->id }}"><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></a>
                            <div id="validacion-carga-{{ $carga->id }}" class="djibr-validacion-overlay" role="dialog" aria-modal="true" aria-label="Validación de carga de {{ $meses[$fila['mes']] }}">
                                <section class="djibr-validacion-panel">
                                    <div class="djibr-validacion-titulo"><h3>Validación · {{ $meses[$fila['mes']] }} {{ $data->anio }}</h3><a href="#" aria-label="Cerrar validación">Cerrar ×</a></div>
                                    <p><strong>Registros importados:</strong> {{ $carga->registros }}</p>
                                    <p><strong>Fecha de corte:</strong> {{ $carga->corte->format('d/m/Y h:i A') }}</p>
                                    @if ($carga->resumen !== [])
                                        @foreach (['oportunidades' => 'Por oportunidad', 'estados' => 'Por estado'] as $clave => $titulo)
                                            @if (!empty($carga->resumen[$clave]) && is_array($carga->resumen[$clave]))
                                                <h4>{{ $titulo }}</h4><ul>@foreach ($carga->resumen[$clave] as $estado => $cantidad)<li>{{ str_replace('_', ' ', ucfirst(mb_strtolower((string) $estado))) }}: {{ $cantidad }}</li>@endforeach</ul>
                                            @endif
                                        @endforeach
                                        @if (!empty($carga->resumen['advertencias']))
                                            <h4>Advertencias</h4><ul>@foreach ($carga->resumen['advertencias'] as $advertencia)<li>{{ $advertencia }}</li>@endforeach</ul>
                                        @endif
                                    @else
                                        <p>El sistema conserva los datos de esta carga, pero no dispone de un desglose de validación almacenado.</p>
                                    @endif
                                </section>
                            </div>
                        @endif
                        @if ($carga && $data->puede->operar)
                            <button type="button" class="djibr-icon-action" title="Editar" aria-label="Editar carga de {{ $meses[$fila['mes']] }}" data-carga="{{ $carga->id }}" data-mes="{{ $carga->mes }}" data-testid="btn-editar-{{ $carga->id }}" @click="abrirEditar"><span aria-hidden="true"><svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20H4v-8L16.5 4.5a2.12 2.12 0 0 1 3 3L12 20z"/><path d="m14.5 6.5 3 3"/></svg></span></button>
                        @endif
                        @if ($carga && $data->puede->eliminar)
                            <form class="djibr-en-linea" method="POST" action="{{ route('cargas.destroy', $carga->id, false) }}" x-data="confirmarEnvio" data-mensaje="¿Eliminar la carga de {{ $meses[$carga->mes] }} {{ $data->anio }}? Esta acción no se puede deshacer." @submit="confirmar">
                                @csrf @method('DELETE')
                                <button type="submit" class="djibr-icon-action djibr-icon-action--danger" title="Eliminar" aria-label="Eliminar carga de {{ $meses[$fila['mes']] }}" data-testid="btn-eliminar-{{ $carga->id }}"><span aria-hidden="true"><svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v6m4-6v6"/></svg></span></button>
                            </form>
                        @endif
                        @if (! $carga)
                            @foreach (['Descargar', 'Editar', 'Eliminar', 'Validación'] as $accionInactiva)
                                <button type="button" class="djibr-icon-action" disabled title="{{ $accionInactiva }} no disponible" aria-label="{{ $accionInactiva }} no disponible">@switch($accionInactiva)@case('Descargar')↓@break @case('Editar')✎@break @case('Validación')◉@break @default × @endswitch</button>
                            @endforeach
                        @endif
                        @if (! $carga && ! $data->puede->operar)<span>-</span>@endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($data->puede->operar)
        @include('data.partials.modal-carga')
    @endif
</div>
