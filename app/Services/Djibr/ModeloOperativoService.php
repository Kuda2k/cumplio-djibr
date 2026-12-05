<?php

namespace App\Services\Djibr;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Modelo persistente multianual: los años se agregan, no se recrean.
 * La sincronización CORE se solicita después del commit local y es reintentable.
 */
final class ModeloOperativoService
{
    public function listar(): array
    {
        if (!Schema::hasTable('djibr_modelos_operativos')) return [];
        return DB::table('djibr_modelos_operativos')->whereNull('deleted_at')
            ->orderBy('id')->get()->map(function ($modelo) {
                $periodos = DB::table('djibr_modelo_operativo_periodos')
                    ->where('modelo_operativo_id', $modelo->id)->whereNull('deleted_at')
                    ->orderByDesc('anio')->get()->map(fn ($p) => [
                        'id' => (int) $p->id,
                        'anio' => (int) $p->anio,
                        'fecha_inicio' => (string) $p->fecha_inicio,
                        'fecha_fin' => (string) $p->fecha_fin,
                        'estado' => (string) $p->estado,
                    ])->all();
                return [
                    'id' => (int) $modelo->id,
                    'codigo' => (string) $modelo->codigo,
                    'denominacion' => (string) $modelo->denominacion,
                    'tipo_entidad' => (string) $modelo->tipo_entidad,
                    'nivel_gobierno' => (string) $modelo->nivel_gobierno,
                    'estado' => (string) $modelo->estado,
                    'visible' => (bool) $modelo->visible,
                    'core_modelo_operativo_id' => $modelo->core_modelo_operativo_id
                        ? (int) $modelo->core_modelo_operativo_id : null,
                    'sincronizado_at' => $modelo->sincronizado_at ? (string) $modelo->sincronizado_at : null,
                    'periodos' => array_values($periodos),
                ];
            })->all();
    }

    public function guardar(array $payload, int $usuarioCoreId, ?int $modeloId = null): array
    {
        if ($usuarioCoreId < 1) throw new RuntimeException('Usuario CORE no válido.');
        $id = DB::transaction(function () use ($payload, $usuarioCoreId, $modeloId) {
            $now = now();
            $original = null;
            if ($modeloId === null) {
                $modeloId = (int) DB::table('djibr_modelos_operativos')->insertGetId([
                    'codigo' => 'DJIBR-PROVISIONAL-'.bin2hex(random_bytes(8)),
                    'denominacion' => trim((string) $payload['denominacion']),
                    'tipo_entidad' => $payload['tipo_entidad'],
                    'nivel_gobierno' => $payload['nivel_gobierno'],
                    'estado' => 'activo', 'visible' => true,
                    'creado_por_core_id' => $usuarioCoreId,
                    'actualizado_por_core_id' => $usuarioCoreId,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                DB::table('djibr_modelos_operativos')->where('id', $modeloId)
                    ->update(['codigo' => 'DJIBR-MO-'.str_pad((string) $modeloId, 6, '0', STR_PAD_LEFT)]);
                $accion = 'MODELO_OPERATIVO_CREADO';
            } else {
                $original = DB::table('djibr_modelos_operativos')->where('id', $modeloId)
                    ->whereNull('deleted_at')->lockForUpdate()->first();
                if (!$original) throw new RuntimeException('Modelo operativo no encontrado.');
                $accion = 'MODELO_OPERATIVO_AMPLIADO_O_EDITADO';
            }

            // No se eliminan años omitidos en el formulario: protección histórica.
            $previos = DB::table('djibr_modelo_operativo_periodos')
                ->where('modelo_operativo_id', $modeloId)->whereNull('deleted_at')
                ->lockForUpdate()->get()->keyBy('anio');
            $cambios = [];
            foreach ($payload['periodos'] as $index => $periodo) {
                $year = (int) $periodo['anio'];
                $value = [
                    'fecha_inicio' => (string) $periodo['fecha_inicio'],
                    'fecha_fin' => (string) $periodo['fecha_fin'],
                ];
                $old = $previos->get($year);
                if (!$old) {
                    DB::table('djibr_modelo_operativo_periodos')->insert([
                        'modelo_operativo_id' => $modeloId, 'anio' => $year,
                        ...$value, 'orden' => $index + 1, 'estado' => 'activo',
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                    $cambios[] = ['tipo' => 'anio_agregado', 'anio' => $year, 'nuevo' => $value];
                } elseif ((string) $old->fecha_inicio !== $value['fecha_inicio']
                    || (string) $old->fecha_fin !== $value['fecha_fin']) {
                    DB::table('djibr_modelo_operativo_periodos')->where('id', $old->id)->update([
                        ...$value, 'updated_at' => $now,
                    ]);
                    $cambios[] = ['tipo' => 'fechas_actualizadas', 'anio' => $year,
                        'anterior' => ['fecha_inicio' => (string) $old->fecha_inicio,
                            'fecha_fin' => (string) $old->fecha_fin], 'nuevo' => $value];
                }
            }

            $fields = [
                'denominacion' => trim((string) $payload['denominacion']),
                'tipo_entidad' => $payload['tipo_entidad'],
                'nivel_gobierno' => $payload['nivel_gobierno'],
                'actualizado_por_core_id' => $usuarioCoreId,
            ];
            $headerChanged = !$original || $original->denominacion !== $fields['denominacion']
                || $original->tipo_entidad !== $fields['tipo_entidad']
                || $original->nivel_gobierno !== $fields['nivel_gobierno'];
            if ($headerChanged || $cambios) {
                $fields['updated_at'] = $now;
                // No se toca sincronizado_at: updated_at > sincronizado_at marca pendiente.
                DB::table('djibr_modelos_operativos')->where('id', $modeloId)->update($fields);
                $this->auditar($accion, $usuarioCoreId, $modeloId, $cambios);
            }
            return $modeloId;
        }, 3);

        // Sin transacción abierta, nunca bloquear la persistencia local por fallos en CORE.
        $sync = app(ModeloCorePublisher::class)->publicar($id);
        return [
            'record' => collect($this->listar())->firstWhere('id', $id),
            'sync_core' => $sync,
        ];
    }

    public function eliminar(int $modeloId, int $usuarioCoreId): bool
    {
        if ($usuarioCoreId < 1) throw new RuntimeException('Usuario CORE no válido.');
        $ok = DB::transaction(function () use ($modeloId, $usuarioCoreId) {
            $modelo = DB::table('djibr_modelos_operativos')->where('id', $modeloId)
                ->whereNull('deleted_at')->lockForUpdate()->first();
            if (!$modelo) return false;
            // No desactivar automáticamente un modelo ya asignable en CORE: primero
            // debe verificarse que no tenga entidades activas.
            if ($modelo->core_modelo_operativo_id !== null) {
                throw new RuntimeException('Modelo publicado en CORE: desactivación bloqueada hasta validar asignaciones vigentes.');
            }
            $now = now();
            // Mantener los períodos físicamente, preservando su historial.
            DB::table('djibr_modelos_operativos')->where('id', $modeloId)->update([
                'estado' => 'inactivo', 'visible' => false, 'deleted_at' => $now,
                'actualizado_por_core_id' => $usuarioCoreId, 'updated_at' => $now,
            ]);
            $this->auditar('MODELO_OPERATIVO_DESACTIVADO', $usuarioCoreId, $modeloId, []);
            return true;
        }, 3);
        if ($ok) app(ModeloCorePublisher::class)->publicar($modeloId);
        return $ok;
    }

    private function auditar(string $accion, int $usuarioCoreId, int $modeloId, array $cambios): void
    {
        DB::table('djibr_auditoria')->insert([
            'usuario_core_id' => $usuarioCoreId,
            'accion' => $accion,
            'detalle' => json_encode(['modelo_operativo_id' => $modeloId, 'cambios' => $cambios],
                JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }
}
