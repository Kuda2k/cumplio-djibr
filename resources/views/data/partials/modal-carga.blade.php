<div class="djibr-modal" x-show="abierto" x-cloak @keydown.escape.window="cerrar" role="dialog" aria-modal="true" aria-labelledby="modal-carga-titulo" data-testid="modal-carga">
    <div class="djibr-modal__fondo" @click="cerrar"></div>

    <form class="djibr-modal__caja" method="POST" :action="accion" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="_method" :value="metodo">
        <input type="hidden" name="reemplazar" :value="valorReemplazar">

        <h2 class="djibr-modal__titulo" id="modal-carga-titulo" x-text="titulo">Cargar reporte de la Contraloría</h2>

        <div x-show="verFormulario">
        <div class="djibr-campo">
            <label for="carga-anio">Año</label>
            <input id="carga-anio" name="anio" type="text" value="{{ $data->anio }}" readonly data-testid="modal-anio">
        </div>

        <div class="djibr-campo">
            <label for="carga-mes">Mes</label>
            <select id="carga-mes" name="mes" x-model="mes" data-testid="modal-mes">
                @foreach (\App\Djibr\Support\FechaEs::MESES as $numero => $nombre)
                    <option value="{{ $numero }}">{{ $nombre }}</option>
                @endforeach
            </select>
        </div>

        <div class="djibr-campo">
            <label for="carga-archivo">Archivo (.xlsx, máx. 5 MB)</label>
            <input id="carga-archivo" name="archivo" type="file" accept=".xlsx" @change="elegirArchivo" data-testid="modal-archivo">
            <p class="djibr-ayuda">Sube el Excel tal cual lo descargaste del aplicativo de la Contraloría. No lo edites.</p>
        </div>

        <div class="djibr-aviso" x-show="reemplaza" x-cloak data-testid="modal-reemplazo">
            <p x-text="mensajeReemplazo">Ya existe una carga para este mes.</p>
            <label class="djibr-aviso__confirmar">
                <input type="checkbox" x-model="confirmado" data-testid="modal-confirmar">
                Sí, reemplazarla
            </label>
        </div>

        </div>

        @if ($data->resultado?->resumen)
            @php($resumen = $data->resultado->resumen)
            <div class="djibr-resultado djibr-resultado--ok" x-show="verResumen" data-testid="modal-resumen">
                <h3>Carga lista</h3>
                @if (isset($resumen['titulo']))
                    <p data-testid="modal-resumen-titulo"><strong>{{ $resumen['titulo'] }}</strong></p>
                @endif
                <p>{{ $resumen['registros'] }} registros · corte {{ $resumen['corte'] }}</p>
                <ul>
                    @foreach ($resumen['oportunidades'] as $nombre => $n)
                        <li>{{ $nombre }}: {{ $n }}</li>
                    @endforeach
                </ul>
                <ul>
                    @foreach ($resumen['estados'] as $nombre => $n)
                        <li>{{ $nombre }}: {{ $n }}</li>
                    @endforeach
                </ul>
                @foreach ($data->resultado->advertencias as $advertencia)
                    <p class="djibr-resultado__advertencia">⚠ {{ $advertencia }}</p>
                @endforeach
            </div>
        @endif

        @if ($data->resultado && $data->resultado->errores !== [])
            <div class="djibr-resultado djibr-resultado--error" x-show="verErrores" data-testid="modal-errores">
                <h3>No se pudo cargar el archivo</h3>
                <ul>
                    @foreach (array_slice($data->resultado->errores, 0, 20) as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="djibr-modal__botones">
            <button type="button" class="djibr-boton" @click="cerrar" x-text="textoCerrar" data-testid="modal-cancelar">Cancelar</button>
            <button type="submit" class="djibr-boton djibr-boton--primario" x-show="verFormulario" :disabled="!puedeEnviar" data-testid="modal-enviar">Validar y cargar</button>
        </div>
    </form>
</div>
