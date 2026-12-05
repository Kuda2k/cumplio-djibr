<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Feriados globales (`entidad_id` nulo) desde referencia/feriados_seed.csv. Idempotente: el índice único
 * parcial no sirve con `upsert()` de Eloquent, así que va `INSERT … ON CONFLICT … DO NOTHING` a mano.
 * Escribe sin pasar por Eloquent, o sea sin EntidadScope (son datos globales).
 */
class FeriadosSeeder extends Seeder
{
    public function run(): void
    {
        $ruta = base_path('referencia/feriados_seed.csv');
        $lineas = @file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($lineas === false) {
            throw new RuntimeException("No se pudo leer {$ruta}");
        }

        foreach (array_slice($lineas, 1) as $linea) { // la primera línea es la cabecera
            [$fecha, $tipo, $motivo] = str_getcsv($linea, ',', '"', '');

            DB::statement(
                'INSERT INTO djibr_feriados (entidad_id, fecha, tipo, motivo, created_at, updated_at)
                 VALUES (NULL, ?, ?, ?, now(), now())
                 ON CONFLICT (fecha) WHERE entidad_id IS NULL DO NOTHING',
                [$fecha, $tipo, $motivo],
            );
        }
    }
}
