<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Anti-replay: `jti` ya usado. La clave primaria es el propio `jti`. */
class TicketUsado extends Model
{
    protected $table = 'djibr_tickets_usados';

    protected $primaryKey = 'jti';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['jti', 'entidad_id', 'usuario_core_id', 'exp', 'usado_at'];

    protected function casts(): array
    {
        return [
            'exp' => 'immutable_datetime',
            'usado_at' => 'immutable_datetime',
        ];
    }
}
