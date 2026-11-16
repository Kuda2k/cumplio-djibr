<?php

namespace App\Models\Dji;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Sin SoftDeletes: la migración original no incluía deleted_at. */
final class Catalogo extends Model
{
    protected $table = 'dji_catalogos';

    protected $fillable = ['codigo', 'nombre', 'descripcion', 'activo', 'orden'];

    protected $casts = ['activo' => 'boolean', 'orden' => 'integer'];

    public function opciones(): HasMany
    {
        return $this->hasMany(CatalogoOpcion::class, 'catalogo_id');
    }
}
