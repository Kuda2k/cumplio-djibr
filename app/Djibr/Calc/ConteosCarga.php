<?php

namespace App\Djibr\Calc;

use App\Models\Carga;
use App\Models\Registro;

/** Conteos de una carga por oportunidad y estado (una sola consulta agrupada). */
final class ConteosCarga
{
    /** @return array<string, array<string, int>> oportunidad → estado → registros */
    public static function porOportunidadEstado(Carga $carga): array
    {
        $conteos = [];

        $filas = Registro::where('carga_id', $carga->id)->toBase()
            ->selectRaw('oportunidad, estado, count(*) AS n')->groupBy('oportunidad', 'estado')->get();

        foreach ($filas as $f) {
            $conteos[$f->oportunidad][$f->estado] = (int) $f->n;
        }

        return $conteos;
    }

    /** @return array<string, int> estado → registros, de todas las oportunidades */
    public static function porEstado(Carga $carga): array
    {
        return array_map('intval', Registro::where('carga_id', $carga->id)->toBase()
            ->selectRaw('estado, count(*) AS n')->groupBy('estado')->pluck('n', 'estado')->all());
    }
}
