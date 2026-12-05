<?php

namespace App\Djibr\Core;

use App\Models\Entidad;
use Illuminate\Support\Facades\DB;

/**
 * Fuente única de períodos DJIBR: djibr_modelo_operativo_periodos.
 * CORE autoriza el modelo mediante el contexto firmado; DJIBR define sus períodos.
 * La configuración heredada de la entidad sirve solo para localizar el código
 * del modelo cuando un proceso interno no dispone del contexto de sesión.
 */
final class AniosHabilitadosResolver
{
    public const MAXIMO = 7;
    public const ANIO_MIN = 2019;
    public const ANIO_MAX = 2100;

    /** @return list<int> */
    public function paraEntidadDeSesion(int $entidadId): array
    {
        return $this->paraEntidad($entidadId, ContextoSesion::ctx());
    }

    /** @param array<string,mixed> $ctx @return list<int> */
    public function paraEntidad(int $entidadId, array $ctx = []): array
    {
        return $this->resolver(
            Entidad::find($entidadId) ?? new Entidad(['id' => $entidadId, 'nombre' => '']),
            $ctx
        );
    }

    /** @param array<string,mixed> $ctx @return list<int> */
    public function resolver(Entidad $entidad, array $ctx): array
    {
        // Ante un contexto CORE con código de modelo explícito, no utilizar
        // un código heredado diferente para conceder acceso a otros períodos.
        $codigoContexto = $ctx['modelo_operativo'] ?? null;
        $codigoEntidad = $entidad->modelo_operativo;
        if (is_string($codigoContexto) && trim($codigoContexto) !== '') {
            if (is_string($codigoEntidad) && trim($codigoEntidad) !== ''
                && !hash_equals(trim($codigoContexto), trim($codigoEntidad))) {
                return [];
            }
            $codigo = trim($codigoContexto);
        } else {
            $codigo = is_string($codigoEntidad) ? trim($codigoEntidad) : '';
        }

        if (!preg_match('/^djibr:modelo:([1-9][0-9]*)$/D', $codigo, $coincidencia)) {
            return [];
        }
        $modeloId = (int) $coincidencia[1];
        if ($modeloId < 1) {
            return [];
        }

        $modelo = DB::table('djibr_modelos_operativos')
            ->where('id', $modeloId)
            ->where('estado', 'activo')
            ->where('visible', true)
            ->whereNull('deleted_at')
            ->first(['id', 'core_modelo_operativo_id']);
        if ($modelo === null || $modelo->core_modelo_operativo_id === null) {
            return [];
        }

        $anios = DB::table('djibr_modelo_operativo_periodos')
            ->where('modelo_operativo_id', $modeloId)
            ->where('estado', 'activo')
            ->whereNull('deleted_at')
            ->where('anio', '>=', self::ANIO_MIN)
            ->where('anio', '<=', self::ANIO_MAX)
            ->orderBy('anio')
            ->pluck('anio')
            ->map(fn ($anio) => (int) $anio)
            ->unique()
            ->values()
            ->all();

        // Cuando CORE provee una restricción explícita, nunca ampliarla.
        // La lista CORE no crea períodos: solamente restringe los que DJIBR autoriza.
        if (array_key_exists('anios_habilitados', $ctx) && is_array($ctx['anios_habilitados'])) {
            $permitidos = array_values(array_filter(array_map(
                static fn ($anio) => is_numeric($anio) ? (int) $anio : 0,
                $ctx['anios_habilitados']
            ), static fn (int $anio) => $anio >= self::ANIO_MIN && $anio <= self::ANIO_MAX));
            $anios = array_values(array_intersect($anios, $permitidos));
        }

        sort($anios, SORT_NUMERIC);
        return array_slice($anios, -self::MAXIMO);
    }
}
