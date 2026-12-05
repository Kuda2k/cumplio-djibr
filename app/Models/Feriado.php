<?php

namespace App\Models;

use App\Models\Scopes\EntidadScope;
use Illuminate\Database\Eloquent\Model;

/**
 * Feriado global (`entidad_id` nulo) o de una entidad. El scope trae los de la entidad activa y los globales.
 * Para sembrar o editar los globales: `withoutGlobalScopes()` y solo desde seeders o con rol SUPER/ADMIN_CORE.
 */
class Feriado extends Model
{
    protected $table = 'djibr_feriados';

    protected $fillable = ['entidad_id', 'fecha', 'tipo', 'motivo', 'creado_por'];

    protected static function booted(): void
    {
        static::addGlobalScope(new EntidadScope(incluirGlobales: true));
    }

    protected function casts(): array
    {
        return ['fecha' => 'immutable_date'];
    }

    public function esGlobal(): bool
    {
        return $this->entidad_id === null;
    }
}
