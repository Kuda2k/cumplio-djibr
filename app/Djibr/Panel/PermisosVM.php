<?php

namespace App\Djibr\Panel;

use App\Djibr\Core\DjibrPermissions;

final readonly class PermisosVM
{
    public function __construct(
        public bool $consultar,
        public bool $reportar,
        public bool $operar,
        public bool $eliminar = false,
        public bool $feriadosGlobales = false,
    ) {}

    /** @param array<string, mixed> $ctx */
    public static function desdeCtx(array $ctx): self
    {
        $permisos = DjibrPermissions::desde($ctx);

        return new self(
            $permisos->puede('consultar'),
            $permisos->puede('reportar'),
            $permisos->puede('operar'),
            $permisos->puede('eliminar'),
            $permisos->puede('feriados_globales'),
        );
    }
}
