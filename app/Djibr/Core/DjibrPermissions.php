<?php

namespace App\Djibr\Core;

use Illuminate\Support\Str;

/**
 * Permisos del usuario a partir del ctx del CORE (PLAN §8.6), en este orden:
 * 1) ctx.permisos; 2) nivel de acceso (y perfil en NIVEL_3); 3) rol SUPER / ADMIN_CORE.
 * Sin ningún dato no se permite nada.
 */
final class DjibrPermissions
{
    /** Las siete claves de `ctx.permisos` del CORE (con o sin prefijo `puede_`). */
    public const CLAVES = ['consultar', 'reportar', 'operar', 'editar', 'eliminar', 'cargar_evidencia', 'administrar'];

    private const ROLES_CORE = ['SUPER', 'ADMIN_CORE'];

    private const PERFILES_NIVEL_3_CON_REPORTE = ['TITULAR', 'FUNCIONARIO_RESPONSABLE', 'ADMIN_ENTIDAD'];

    /** @param array<string, bool> $permisos */
    private function __construct(
        private readonly array $permisos,
        private readonly bool $feriadosGlobales,
    ) {}

    /** @param array<string, mixed> $ctx */
    public static function desde(array $ctx): self
    {
        $rolCore = in_array(strtoupper((string) ($ctx['rol_codigo'] ?? '')), self::ROLES_CORE, true);

        return new self(
            self::deClaves($ctx['permisos'] ?? null)
                ?? self::deNivel($ctx)
                ?? ($rolCore ? array_fill_keys(self::CLAVES, true) : array_fill_keys(self::CLAVES, false)),
            $rolCore,
        );
    }

    /**
     * Acciones: consultar, reportar, operar, eliminar, administrar, feriados_globales.
     * `eliminar` es `operar` si el CORE no manda esa clave (PLAN §8.6, a confirmar con Jaime).
     */
    public function puede(string $accion): bool
    {
        return match ($accion) {
            'feriados_globales' => $this->feriadosGlobales,
            'eliminar' => $this->permisos['eliminar'] ?? $this->permisos['operar'] ?? false,
            default => $this->permisos[$accion] ?? false,
        };
    }

    /**
     * Acepta las claves con o sin prefijo `puede_` y valores booleanos o 0/1.
     *
     * @return ?array<string, bool> null si no hay ninguna clave reconocida
     */
    private static function deClaves(mixed $permisos): ?array
    {
        if (! is_array($permisos)) {
            return null;
        }

        $resultado = [];

        foreach ($permisos as $clave => $valor) {
            $clave = preg_replace('/^puede_/', '', strtolower((string) $clave));

            if (in_array($clave, self::CLAVES, true)) {
                $resultado[$clave] = filter_var($valor, FILTER_VALIDATE_BOOLEAN);
            }
        }

        return $resultado === [] ? null : $resultado;
    }

    /**
     * @param  array<string, mixed>  $ctx
     * @return ?array<string, bool>
     */
    private static function deNivel(array $ctx): ?array
    {
        $nivel = self::nivel($ctx);

        return match ($nivel) {
            1 => ['consultar' => true, 'reportar' => true, 'operar' => true],
            2 => ['consultar' => true, 'reportar' => true],
            3 => [
                'consultar' => true,
                'reportar' => in_array(strtoupper((string) ($ctx['perfil_codigo'] ?? '')), self::PERFILES_NIVEL_3_CON_REPORTE, true),
            ],
            default => null,
        };
    }

    /**
     * Nivel 1-3 a partir del ctx. El CORE no manda un código de nivel: `nivel_acceso_nombre` es el texto de la tabla
     * `niveles_acceso` ("Edicion, consultas y reportes" / "Consultas y reportes" / "Consultas") y el perfil se llama
     * `ESTANDAR_NIVEL_n` (docs/NOTAS_CORE.md). Se prueba, en orden: `NIVEL_n` en el nombre, `NIVEL_n` en el perfil,
     * el texto del CORE y, por último, `nivel_acceso_id`.
     *
     * @param  array<string, mixed>  $ctx
     */
    private static function nivel(array $ctx): ?int
    {
        foreach ([$ctx['nivel_acceso_nombre'] ?? '', $ctx['perfil_codigo'] ?? ''] as $texto) {
            if (preg_match('/NIVEL[_\s]?([123])/i', (string) $texto, $m)) {
                return (int) $m[1];
            }
        }

        $nombre = strtolower(trim(Str::ascii((string) ($ctx['nivel_acceso_nombre'] ?? ''))));
        $porTexto = ['edicion, consultas y reportes' => 1, 'consultas y reportes' => 2, 'consultas' => 3][$nombre] ?? null;

        if ($porTexto !== null) {
            return $porTexto;
        }

        $id = $ctx['nivel_acceso_id'] ?? null;

        return in_array($id, [1, 2, 3, '1', '2', '3'], true) ? (int) $id : null;
    }
}
