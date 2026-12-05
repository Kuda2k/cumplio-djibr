<?php

namespace App\Models;

use App\Djibr\Calc\Estado;
use App\Djibr\Calc\Oportunidad;
use App\Models\Scopes\EntidadScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una fila del Excel de la Contraloría. Solo tiene `created_at`. */
#[ScopedBy([EntidadScope::class])]
class Registro extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'djibr_registros';

    protected $fillable = [
        'carga_id', 'entidad_id', 'numeral', 'tipo_doc', 'dni', 'nombre', 'cargo', 'tipo_firma',
        'oportunidad', 'oportunidad_raw', 'anio_presupuestal', 'fecha_inicio', 'fecha_cese',
        'fecha_presentacion', 'fecha_observacion', 'estado', 'estado_raw', 'rol', 'dias_presentacion',
        'tipo_cese', 'fila_original',
    ];

    protected function casts(): array
    {
        return [
            'numeral' => 'integer',
            'anio_presupuestal' => 'integer',
            'oportunidad' => Oportunidad::class,
            'estado' => Estado::class,
            'fecha_inicio' => 'immutable_date',
            'fecha_cese' => 'immutable_date',
            'fecha_presentacion' => 'immutable_date',
            'fecha_observacion' => 'immutable_date',
            'fila_original' => 'array',
        ];
    }

    public function carga(): BelongsTo
    {
        return $this->belongsTo(Carga::class, 'carga_id');
    }
}
