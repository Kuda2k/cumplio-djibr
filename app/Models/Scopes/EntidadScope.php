<?php

namespace App\Models\Scopes;

use App\Djibr\Core\CurrentEntidad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Toda consulta lleva `entidad_id` de la entidad activa (PLAN §12). Feriado usa `incluirGlobales`:
 * entidad activa o `NULL` (feriados nacionales). Sin entidad activa lanza excepción.
 */
final class EntidadScope implements Scope
{
    public function __construct(private readonly bool $incluirGlobales = false) {}

    public function apply(Builder $builder, Model $model): void
    {
        $columna = $model->qualifyColumn('entidad_id');
        $entidad = CurrentEntidad::id();

        if ($this->incluirGlobales) {
            $builder->where(fn (Builder $q) => $q->where($columna, $entidad)->orWhereNull($columna));

            return;
        }

        $builder->where($columna, $entidad);
    }
}
