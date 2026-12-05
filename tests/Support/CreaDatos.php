<?php

namespace Tests\Support;

use App\Models\Carga;
use App\Models\Entidad;
use App\Models\Feriado;
use App\Models\Registro;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Fabricantes mínimos para las pruebas de base de datos (todo inventado). */
trait CreaDatos
{
    protected function entidad(int $id, string $nombre = 'Entidad Demo'): Entidad
    {
        return Entidad::create(['id' => $id, 'nombre' => $nombre.' '.$id]);
    }

    /** @param array<string, mixed> $extra */
    protected function carga(int $entidadId, int $anio = 2026, int $mes = 10, array $extra = []): Carga
    {
        return Carga::create($extra + [
            'entidad_id' => $entidadId,
            'anio' => $anio,
            'mes' => $mes,
            'fecha_corte' => "{$anio}-{$mes}-14 03:00:00",
            'entidad_reporte' => 'ENTIDAD DEMO',
            'archivo_path' => "djibr/{$entidadId}/{$anio}/demo.xlsx",
            'archivo_nombre' => 'demo.xlsx',
            'archivo_sha256' => str_repeat('a', 64),
            'archivo_bytes' => 1000,
            'total_registros' => 0,
            'resumen' => ['total' => 0],
            'usuario_core_id' => 7,
        ]);
    }

    /** @param array<string, mixed> $extra */
    protected function registro(Carga $carga, array $extra = []): Registro
    {
        return Registro::create($extra + [
            'carga_id' => $carga->id,
            'entidad_id' => $carga->entidad_id,
            'numeral' => 1,
            'tipo_doc' => 'D.N.I.',
            'dni' => '90000037',
            'nombre' => 'PERSONA DEMO UNO',
            'cargo' => 'CARGO DEMO 001',
            'oportunidad' => 'INICIO',
            'oportunidad_raw' => 'AL INICIO',
            'anio_presupuestal' => $carga->anio,
            'estado' => 'PRESENTADO',
            'estado_raw' => 'PRESENTADO',
            'fila_original' => ['NUMERAL' => '1'],
        ]);
    }

    /** @param array<string, mixed> $extra */
    protected function feriado(?int $entidadId, string $fecha, array $extra = []): Feriado
    {
        return Feriado::create($extra + ['entidad_id' => $entidadId, 'fecha' => $fecha, 'tipo' => 'Nacional', 'motivo' => 'Motivo demo']);
    }

    /**
     * En PostgreSQL un error dentro de la transacción de la prueba la deja abortada. Se ejecuta en un
     * savepoint (transacción anidada) para poder seguir consultando después de la violación esperada.
     */
    protected function violacion(callable $fn): QueryException
    {
        try {
            DB::transaction($fn);
        } catch (QueryException $e) {
            return $e;
        }

        $this->fail('Se esperaba una violación de restricción de PostgreSQL y no ocurrió.');
    }
}
