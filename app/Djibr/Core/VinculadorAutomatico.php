<?php

declare(strict_types=1);

namespace App\Djibr\Core;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * R114. Concilia cargos EXACTOS con el catálogo vivo de CORE, aislado por entidad.
 * No adivina órganos, no reasigna sujetos ya vinculados y no modifica cargas DJIBR.
 */
final class VinculadorAutomatico
{
    private const MOTIVO = 'AUTO_CARGO_EXACTO_CORE';

    public function __construct(private readonly CatalogoOyuoCore $core) {}

    /**
     * @return array{pendientes:int,unicos:int,ambiguos:int,sin_match:int,aplicados:int}
     */
    public function ejecutar(int $entidadId, bool $aplicar = false): array
    {
        if ($entidadId < 1) {
            throw new RuntimeException('Entidad inválida para vinculación.');
        }

        // Se consulta exclusivamente el directorio de la entidad solicitada.
        $pendientes = DB::table('djibr_sujetos_oyuo')
            ->where('entidad_id', $entidadId)
            ->whereNull('oyuo_core_id')
            ->orderBy('id')
            ->get(['id', 'cargo_clave'])
            ->map(static fn ($fila): array => [
                'id' => (int) $fila->id,
                'cargo_clave' => (string) $fila->cargo_clave,
            ])->all();

        if ($pendientes === []) {
            return ['pendientes'=>0, 'unicos'=>0, 'ambiguos'=>0,
                'sin_match'=>0, 'aplicados'=>0];
        }

        // Nunca utilizar el caché de 30 s para confirmar una escritura.
        // CORE autentica y autoriza la consulta individual por entidad.
        $catalogo = $this->core->obtener($entidadId);
        $plan = self::prepararPlan($pendientes, $catalogo);
        $aplicados = 0;

        if ($aplicar && $plan['asignaciones'] !== []) {
            $aplicados = DB::transaction(function () use ($entidadId, $plan): int {
                $contador = 0;
                // Compatible con el bloqueo de SincronizarSujetosOyuo:
                // serializa la misma entidad y evita intercalaciones innecesarias.
                $entidad = DB::table('djibr_entidades')->where('id', $entidadId)
                    ->lockForUpdate()->first(['id']);
                if ($entidad === null) {
                    throw new RuntimeException('Entidad DJIBR inexistente.');
                }
                foreach ($plan['asignaciones'] as $sujetoId => $organoId) {
                    $ahora = now();
                    // Condición idempotente: JAMÁS sobrescribir vinculación manual.
                    $modificados = DB::table('djibr_sujetos_oyuo')
                        ->where('id', (int) $sujetoId)
                        ->where('entidad_id', $entidadId)
                        ->whereNull('oyuo_core_id')
                        ->update(['oyuo_core_id' => (int) $organoId, 'updated_at' => $ahora]);
                    if ($modificados !== 1) {
                        continue;
                    }
                    // Historial en la MISMA transacción; si falla, se revierte
                    // también la vinculación. NULL = acto automático, sin suplantar usuario.
                    DB::table('djibr_sujetos_oyuo_historial')->insert([
                        'sujeto_oyuo_id' => (int) $sujetoId,
                        'entidad_id' => $entidadId,
                        'oyuo_core_id_anterior' => null,
                        'oyuo_core_id_nuevo' => (int) $organoId,
                        'usuario_core_id' => null,
                        'motivo' => self::MOTIVO,
                        'created_at' => $ahora,
                    ]);
                    $contador++;
                }
                return $contador;
            }, 3);
        }

        return [
            'pendientes' => $plan['pendientes'],
            'unicos' => $plan['unicos'],
            'ambiguos' => $plan['ambiguos'],
            'sin_match' => $plan['sin_match'],
            'aplicados' => $aplicados,
        ];
    }

    /**
     * Función pura para auditar el criterio. Catálogo: ID => nombre, cargo.
     * Si dos órganos comparten cargo, no se vincula ninguno por inferencia.
     *
     * @param array<int,array{id:int,cargo_clave:string}> $pendientes
     * @param array<int,array{id:int,nombre:string,cargo:string}> $catalogo
     * @return array{pendientes:int,unicos:int,ambiguos:int,sin_match:int,asignaciones:array<int,int>}
     */
    public static function prepararPlan(array $pendientes, array $catalogo): array
    {
        $index = [];
        foreach ($catalogo as $organo) {
            $id = (int) ($organo['id'] ?? 0);
            $cargo = $organo['cargo'] ?? null;
            if ($id < 1 || !is_string($cargo)) {
                throw new RuntimeException('Catálogo CORE sin identificador/cargo válido.');
            }
            $normalizado = self::normalizar($cargo);
            if ($normalizado !== '') {
                $index[$normalizado][$id] = true;
            }
        }

        $salida = [
            'pendientes' => 0, 'unicos' => 0, 'ambiguos' => 0,
            'sin_match' => 0, 'asignaciones' => [],
        ];
        foreach ($pendientes as $sujeto) {
            $id = (int) ($sujeto['id'] ?? 0);
            if ($id < 1 || !is_string($sujeto['cargo_clave'] ?? null)) {
                throw new RuntimeException('Sujeto sin clave de cargo válida.');
            }
            $salida['pendientes']++;
            $cargo = self::normalizar($sujeto['cargo_clave']);
            $destinos = $cargo === '' ? [] : array_keys($index[$cargo] ?? []);
            if (count($destinos) === 1) {
                $salida['unicos']++;
                $salida['asignaciones'][$id] = (int) $destinos[0];
            } elseif (count($destinos) > 1) {
                $salida['ambiguos']++;
            } else {
                $salida['sin_match']++;
            }
        }
        return $salida;
    }

    /** Igual criterio R113: NFKD, minúsculas y espacios normalizados. */
    public static function normalizar(string $valor): string
    {
        $valor = mb_strtolower(trim($valor), 'UTF-8');
        if (class_exists(\Normalizer::class)) {
            $normalizado = \Normalizer::normalize($valor, \Normalizer::FORM_KD);
            if (is_string($normalizado)) {
                $valor = preg_replace('/\p{Mn}+/u', '', $normalizado) ?? $normalizado;
            }
        }
        // Alternativa estable cuando la extensión intl no está habilitada.
        $valor = strtr($valor, [
            'á'=>'a','à'=>'a','ä'=>'a','â'=>'a','ã'=>'a',
            'é'=>'e','è'=>'e','ë'=>'e','ê'=>'e',
            'í'=>'i','ì'=>'i','ï'=>'i','î'=>'i',
            'ó'=>'o','ò'=>'o','ö'=>'o','ô'=>'o','õ'=>'o',
            'ú'=>'u','ù'=>'u','ü'=>'u','û'=>'u',
            'ñ'=>'n','ç'=>'c',
        ]);
        return trim(preg_replace('/\s+/u', ' ', $valor) ?? $valor);
    }
}
