<?php

namespace App\Djibr\Core;

/**
 * ctx de desarrollo (PLAN §8.7): entidad ficticia, sin datos reales.
 */
final class ContextoDemo
{
    public const ENTIDAD_ID = 1;

    /**
     * @param  string  $nivel  NIVEL_1 (opera), NIVEL_2 (reporta) o NIVEL_3 (consulta)
     * @return array<string, mixed>
     */
    public static function ctx(string $nivel = 'NIVEL_1'): array
    {
        $nivel = in_array($nivel, ['NIVEL_1', 'NIVEL_2', 'NIVEL_3'], true) ? $nivel : 'NIVEL_1';

        return [
            'entidad_nombre' => 'Municipalidad Demo de Prueba',
            'entidad_logo_url' => '/demo/logo-demo.svg',
            'titular' => 'Titular Demo',
            'titular_cargo' => 'Alcalde',
            'funcionario_responsable' => 'Funcionario Demo',
            'funcionario_responsable_cargo' => 'Gerente Municipal',
            'operador' => 'Operador Demo',
            'usuario_nombre' => 'Usuario Demo',
            'perfil_codigo' => 'OPERADOR',
            'perfil_nombre' => 'Operador',
            'nivel_acceso_id' => (int) substr($nivel, -1),
            'nivel_acceso_nombre' => $nivel,
            'rol_nombre' => 'Operador',
            'modelo_operativo_nombre' => 'DJIBR 24-26 - M.Demo',
        ];
    }

    public static function contexto(string $nivel = 'NIVEL_1'): CoreContext
    {
        return new CoreContext(
            usuarioId: 1,
            entidadId: self::ENTIDAD_ID,
            sistemaId: 1,
            exp: time() + 8 * 3600,
            jti: 'dev-demo',
            ctx: self::ctx($nivel),
        );
    }
}
