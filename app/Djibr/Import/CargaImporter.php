<?php

namespace App\Djibr\Import;

use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\AuditoriaService;
use App\Djibr\Core\CoreContext;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Core\EntidadSync;
use App\Models\Carga;
use App\Models\Registro;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use Throwable;

/**
 * Guarda el reporte de la Contraloría como carga mensual (PLAN §7.4). Todo en una transacción; el archivo viejo
 * se borra solo después del commit. Ni la auditoría ni los logs reciben datos de las filas.
 */
final class CargaImporter
{
    private const LOTE = 500;

    public function __construct(
        private readonly ContraloriaParser $parser,
        private readonly AniosHabilitadosResolver $anios,
        private readonly AuditoriaService $auditoria,
    ) {}

    /**
     * Crea la carga del mes o, con `$reemplazar`, reemplaza la que ya existe. Con `$origen` (edición) además
     * mueve esa carga al mes elegido, conservando su ID.
     *
     * @throws InvalidReportException con los errores de PLAN §7.3
     * @throws CargaExistenteException el mes ya tiene carga y no se confirmó el reemplazo
     */
    public function importar(int $entidadId, int $anio, int $mes, UploadedFile $archivo, CoreContext $ctx, bool $reemplazar, ?Carga $origen = null): Carga
    {
        $this->comprobarEntidad($entidadId, $ctx);
        $this->comprobarMes($mes);

        return CurrentEntidad::usar($entidadId, function () use ($entidadId, $anio, $mes, $archivo, $ctx, $reemplazar, $origen) {
            if ($origen !== null && $origen->anio !== $anio) {
                throw new LogicException('Una carga no puede cambiar de año.');
            }

            $entidad = EntidadSync::asegurar($ctx);
            $this->exigirConfirmacion($anio, $mes, $reemplazar, $origen);

            $ruta = $archivo->getRealPath() ?: $archivo->getPathname();
            $nombreOriginal = $archivo->getClientOriginalName();

            ValidaArchivo::validar($ruta, $nombreOriginal);
            $reporte = $this->parser->parse(
                $ruta,
                $anio,
                $this->anios->resolver($entidad, $ctx->ctx),
                is_string($ctx->ctx['entidad_nombre'] ?? null) ? $ctx->ctx['entidad_nombre'] : $entidad->nombre,
            );

            $sha256 = hash_file('sha256', $ruta);
            $rutaNueva = "djibr/{$entidadId}/{$anio}/".Str::uuid().'.xlsx';
            Storage::disk('local')->put($rutaNueva, (string) file_get_contents($ruta));
            $guardado = new ArchivoGuardado($rutaNueva, $nombreOriginal, $sha256, (int) filesize($ruta));

            try {
                [$carga, $accion, $detalle, $archivosViejos] = DB::transaction(
                    fn () => $this->guardar($entidadId, $anio, $mes, $reporte, $ctx, $origen, $guardado, $reemplazar),
                );
            } catch (Throwable $e) {
                Storage::disk('local')->delete($rutaNueva);

                // Dos primeras cargas del mismo mes a la vez: la segunda choca con el índice único y es un 409, no un 500.
                throw $e instanceof UniqueConstraintViolationException ? new CargaExistenteException($anio, $mes) : $e;
            }

            Storage::disk('local')->delete($archivosViejos);
            $this->auditoria->registrar($accion, $entidadId, $ctx->usuarioId, $detalle + ['carga_id' => $carga->id, 'anio' => $anio, 'mes' => $mes, 'total' => $carga->total_registros, 'sha256' => $sha256]);

            // DJIBR-OYUO-AUTO: SOLO después de confirmar la carga y su auditoría.
            // No elimina sujetos ni altera vinculaciones; errores no revierten un Excel válido.
            $this->sincronizarDirectorioOyuo($entidadId);

            return $carga;
        });
    }


    /**
     * El directorio se alimenta al importar/reemplazar un Excel.
     * La tarea diaria vuelve a intentarlo si la sincronización inmediata falla.
     * No bloquear ni falsear el resultado de una carga ya confirmada.
     */
    private function sincronizarDirectorioOyuo(int $entidadId): void
    {
        try {
            $codigo = Artisan::call('djibr:oyuo-sincronizar', [
                '--entidad' => $entidadId,
                '--aplicar' => true,
            ]);
            if ($codigo !== 0) {
                Log::warning('DJIBR_OYUO_AUTO_POST_CARGA_FALLO', [
                    'entidad_id' => $entidadId, 'codigo' => $codigo,
                ]);
            }
        } catch (Throwable $e) {
            // Solo metadatos técnicos: no registrar DNI ni contenido del Excel.
            Log::warning('DJIBR_OYUO_AUTO_POST_CARGA_EXCEPCION', [
                'entidad_id' => $entidadId, 'clase' => get_class($e),
            ]);
        }
    }

    /** Cambia el mes de una carga (sin tocar su archivo). El mes de destino con carga pide confirmación. */
    public function mover(Carga $carga, int $nuevoMes, CoreContext $ctx, bool $reemplazar): Carga
    {
        $this->comprobarEntidad($carga->entidad_id, $ctx);
        $this->comprobarMes($nuevoMes);

        return CurrentEntidad::usar($carga->entidad_id, function () use ($carga, $nuevoMes, $ctx, $reemplazar) {
            if ($nuevoMes === $carga->mes) {
                return $carga;
            }

            $this->exigirConfirmacion($carga->anio, $nuevoMes, $reemplazar, $carga);

            [$movida, $archivosViejos, $reemplazada] = DB::transaction(function () use ($carga, $nuevoMes) {
                $propia = Carga::lockForUpdate()->findOrFail($carga->id);
                $existente = Carga::where('anio', $propia->anio)->where('mes', $nuevoMes)->lockForUpdate()->first();
                $viejos = [];

                if ($existente !== null && $existente->id !== $propia->id) {
                    $viejos[] = $existente->archivo_path;
                    $existente->delete();
                }

                $propia->mes = $nuevoMes;
                $propia->save();

                return [$propia, $viejos, $existente?->id];
            });

            Storage::disk('local')->delete($archivosViejos);
            $this->auditoria->registrar('CARGA_MOVIDA', $movida->entidad_id, $ctx->usuarioId, [
                'carga_id' => $movida->id, 'anio' => $movida->anio, 'mes' => $nuevoMes, 'mes_anterior' => $carga->mes,
                'carga_reemplazada_id' => $reemplazada,
            ]);

            return $movida;
        });
    }

    public function eliminar(Carga $carga, CoreContext $ctx): void
    {
        $this->comprobarEntidad($carga->entidad_id, $ctx);

        CurrentEntidad::usar($carga->entidad_id, function () use ($carga, $ctx) {
            $datos = ['carga_id' => $carga->id, 'anio' => $carga->anio, 'mes' => $carga->mes, 'total' => $carga->total_registros];
            $ruta = $carga->archivo_path;

            DB::transaction(fn () => Carga::lockForUpdate()->findOrFail($carga->id)->delete()); // los registros caen por cascade

            Storage::disk('local')->delete($ruta);
            $this->auditoria->registrar('CARGA_ELIMINADA', $carga->entidad_id, $ctx->usuarioId, $datos);
        });
    }

    /**
     * @return array{Carga, string, array<string, mixed>, list<string>} carga, acción de auditoría, detalle extra, archivos a borrar
     */
    private function guardar(int $entidadId, int $anio, int $mes, ParsedReport $reporte, CoreContext $ctx, ?Carga $origen, ArchivoGuardado $archivo, bool $reemplazar): array
    {
        $existente = Carga::where('anio', $anio)->where('mes', $mes)->lockForUpdate()->first();

        // La confirmación se vuelve a comprobar ya con el mes bloqueado: otra petición pudo crearlo después del primer chequeo.
        if ($existente !== null && $existente->id !== $origen?->id && ! $reemplazar) {
            throw new CargaExistenteException($anio, $mes);
        }

        $carga = $origen !== null ? Carga::lockForUpdate()->findOrFail($origen->id) : $existente;
        $viejos = [];
        $detalle = [];

        if ($origen !== null && $existente !== null && $existente->id !== $origen->id) {
            $viejos[] = $existente->archivo_path;
            $detalle['carga_reemplazada_id'] = $existente->id;
            $existente->delete();
        }

        $carga ??= new Carga(['entidad_id' => $entidadId]);
        $esNueva = ! $carga->exists;
        $mesAnterior = $esNueva ? null : $carga->mes;

        if (! $esNueva) {
            $viejos[] = $carga->archivo_path;
            Registro::where('carga_id', $carga->id)->delete();
        }

        $carga->fill([
            'anio' => $anio,
            'mes' => $mes,
            'fecha_corte' => $reporte->fechaCorte,
            'fecha_emision' => $reporte->fechaEmision,
            'entidad_reporte' => mb_substr($reporte->entidadReporte, 0, 255),
            'periodo_reporte' => $reporte->periodoReporte === null ? null : mb_substr($reporte->periodoReporte, 0, 80),
            'archivo_path' => $archivo->rutaInterna,
            'archivo_nombre' => $this->nombreSeguro($archivo->nombreOriginal),
            'archivo_sha256' => $archivo->sha256,
            'archivo_bytes' => $archivo->bytes,
            'total_registros' => count($reporte->filas),
            'resumen' => $reporte->resumen + ['advertencias' => $reporte->advertencias],
            'usuario_core_id' => $ctx->usuarioId,
            'usuario_nombre' => is_string($ctx->ctx['usuario_nombre'] ?? null) ? mb_substr($ctx->ctx['usuario_nombre'], 0, 200) : null,
        ])->save();

        $this->insertarRegistros($carga, $reporte->filas);

        if ($esNueva) {
            return [$carga, 'CARGA_CREADA', $detalle, $viejos];
        }

        if ($mesAnterior !== $mes) {
            return [$carga, 'CARGA_MOVIDA', $detalle + ['mes_anterior' => $mesAnterior], $viejos];
        }

        return [$carga, 'CARGA_REEMPLAZADA', $detalle, $viejos];
    }

    /** @param list<FilaImportada> $filas */
    private function insertarRegistros(Carga $carga, array $filas): void
    {
        $ahora = now();

        foreach (array_chunk($filas, self::LOTE) as $lote) {
            Registro::insert(array_map(fn (FilaImportada $f) => [
                'carga_id' => $carga->id,
                'entidad_id' => $carga->entidad_id,
                'numeral' => $f->numeral,
                'tipo_doc' => mb_substr($f->tipoDoc, 0, 20),
                'dni' => mb_substr($f->dni, 0, 15),
                'nombre' => mb_substr($f->nombre, 0, 200),
                'cargo' => $f->cargo === null ? null : mb_substr($f->cargo, 0, 400),
                'tipo_firma' => $f->tipoFirma === null ? null : mb_substr($f->tipoFirma, 0, 30),
                'oportunidad' => $f->oportunidad->value,
                'oportunidad_raw' => mb_substr($f->oportunidadRaw, 0, 40),
                'anio_presupuestal' => $f->anio,
                'fecha_inicio' => $f->fechaInicio?->toDateString(),
                'fecha_cese' => $f->fechaCese?->toDateString(),
                'fecha_presentacion' => $f->fechaPresentacion?->toDateString(),
                'fecha_observacion' => $f->fechaObservacion?->toDateString(),
                'estado' => $f->estado->value,
                'estado_raw' => mb_substr($f->estadoRaw, 0, 60),
                'rol' => $f->rol === null ? null : mb_substr($f->rol, 0, 60),
                'dias_presentacion' => $f->diasPresentacion === null ? null : mb_substr($f->diasPresentacion, 0, 40),
                'tipo_cese' => $f->tipoCese === null ? null : mb_substr($f->tipoCese, 0, 80),
                'fila_original' => json_encode($f->original, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'created_at' => $ahora,
            ], $lote));
        }
    }

    /** Resguardo del servidor: el modal ya pide confirmar antes de enviar `reemplazar=1`. */
    private function exigirConfirmacion(int $anio, int $mes, bool $reemplazar, ?Carga $origen): void
    {
        $existente = Carga::where('anio', $anio)->where('mes', $mes)->first();

        if ($existente !== null && $existente->id !== $origen?->id && ! $reemplazar) {
            throw new CargaExistenteException($anio, $mes);
        }
    }

    private function comprobarEntidad(int $entidadId, CoreContext $ctx): void
    {
        if ($entidadId !== $ctx->entidadId) {
            throw new LogicException('La entidad de la carga no es la de la sesión.');
        }
    }

    private function comprobarMes(int $mes): void
    {
        if ($mes < 1 || $mes > 12) {
            throw new InvalidArgumentException('Mes fuera de rango.');
        }
    }

    /** Nombre original sin rutas ni caracteres de control, máx. 255. */
    private function nombreSeguro(string $nombre): string
    {
        $nombre = basename(str_replace('\\', '/', $nombre));
        $nombre = preg_replace('/[\x00-\x1F\x7F"<>|:*?]+/u', '_', $nombre) ?? 'reporte.xlsx';

        return mb_substr($nombre === '' ? 'reporte.xlsx' : $nombre, -255);
    }
}
