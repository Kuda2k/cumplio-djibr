<?php

namespace App\Services\Djibr;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Publicación idempotente DJIBR -> CORE. Los fallos NO anulan el guardado local. */
final class ModeloCorePublisher
{
    public function publicar(int $modeloId): array
    {
        $url = trim((string) config('djibr.modelo_sync.url', ''));
        $key = (string) config('djibr.modelo_sync.key', '');
        // Configuración explícita por entorno; nunca se fija un destino DEV en producción.
        $components = parse_url($url);
        $scheme = is_array($components) ? ($components['scheme'] ?? '') : '';
        $hostname = is_array($components) ? ($components['host'] ?? '') : '';
        $path = is_array($components) ? ($components['path'] ?? '') : '';
        $internalHttp = $scheme === 'http' && in_array($hostname, [
            'cumplio-core-nginx', 'cumplio-core-nginx-prod', 'core',
            'cumplio-core-nginx-dev',
        ], true);
        if (!config('djibr.modelo_sync.enabled', false)
            || strlen($key) < 48 || !is_array($components)
            || $hostname === '' || !in_array($scheme, ['https', 'http'], true)
            || ($scheme === 'http' && !$internalHttp)
            || $path !== '/internal/djibr/modelos-operativos'
            || isset($components['user']) || isset($components['pass'])
            || isset($components['query']) || isset($components['fragment'])) {
            return ['ok' => false, 'message' => 'Sincronización interna no configurada de forma segura.'];
        }
        $hostHeader = trim((string) config('djibr.modelo_sync.host', ''));
        if ($hostHeader !== '' && !preg_match('/^[a-zA-Z0-9.-]+(?::[0-9]{1,5})?$/D', $hostHeader)) {
            return ['ok' => false, 'message' => 'Cabecera de destino CORE inválida.'];
        }

        $modelo = DB::table('djibr_modelos_operativos')->where('id', $modeloId)->first();
        if (!$modelo) return ['ok' => false, 'message' => 'Modelo no encontrado.'];

        $periodos = DB::table('djibr_modelo_operativo_periodos')
            ->where('modelo_operativo_id', $modeloId)->whereNull('deleted_at')
            ->orderBy('anio')->get();
        if ($periodos->isEmpty()) return ['ok' => false, 'message' => 'Modelo sin períodos vigentes.'];

        $revision = CarbonImmutable::parse($modelo->updated_at)->utc()->format('Y-m-d\TH:i:s.u\Z');
        $payload = [
            'sistema' => 'DJIBR',
            'modelo_id' => (int) $modelo->id,
            'codigo' => (string) $modelo->codigo,
            'denominacion' => (string) $modelo->denominacion,
            'tipo_entidad' => (string) $modelo->tipo_entidad,
            'nivel_gobierno' => (string) $modelo->nivel_gobierno,
            'estado' => (string) $modelo->estado,
            'visible' => (bool) $modelo->visible,
            'revision' => $revision,
            'periodos' => $periodos->map(fn ($p) => [
                'anio' => (int) $p->anio,
                'fecha_inicio' => (string) $p->fecha_inicio,
                'fecha_fin' => (string) $p->fecha_fin,
            ])->all(),
        ];
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $timestamp = (string) time();
        $nonce = bin2hex(random_bytes(16));
        $signature = 'sha256='.hash_hmac('sha256', $timestamp."\n".$nonce."\n".$body, $key);
        try {
            $headers = [
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'X-Cumplio-Timestamp' => $timestamp,
                'X-Cumplio-Nonce' => $nonce,
                'X-Cumplio-Signature' => $signature,
            ];
            if ($hostHeader !== '') {
                $headers['Host'] = $hostHeader;
            }
            $response = Http::withHeaders($headers)->withoutRedirecting()
                ->connectTimeout(2)->timeout(8)
                ->withBody($body, 'application/json')->post($url);

            $responseData = $response->json();
            if (!$response->successful() || !is_array($responseData) || !($responseData['ok'] ?? false)
                || !isset($responseData['core_modelo_operativo_id'])) {
                Log::warning('DJIBR modelo pendiente de CORE', [
                    'modelo_id' => $modeloId, 'http' => $response->status(),
                ]);
                return ['ok' => false, 'message' => 'Guardado en DJIBR. Sincronización CORE pendiente.'];
            }
            // CORE puede rechazar una revisión antigua cuando existen cambios concurrentes.
            // Jamás marcar como sincronizada una versión que CORE no aplicó.
            if (!empty($responseData['stale'])) {
                return ['ok' => false, 'message' => 'CORE conserva una revisión posterior; requiere conciliación.'];
            }
            $coreId = (int) $responseData['core_modelo_operativo_id'];
            if ($coreId < 1) return ['ok' => false, 'message' => 'Respuesta CORE inválida.'];
            if ($modelo->core_modelo_operativo_id !== null && (int) $modelo->core_modelo_operativo_id !== $coreId) {
                return ['ok' => false, 'message' => 'El identificador CORE difiere del vínculo DJIBR existente.'];
            }
            // El guardado puede haber cambiado mientras la petición viajaba.
            // Solo marcamos sincronizado si la versión enviada todavía es la vigente.
            DB::table('djibr_modelos_operativos')->where('id', $modeloId)
                ->where('updated_at', $modelo->updated_at)->update([
                    'core_modelo_operativo_id' => $coreId,
                    'sincronizado_at' => now(),
                ]);
            return ['ok' => true, 'message' => 'Modelo publicado automáticamente en CORE.',
                'core_modelo_operativo_id' => $coreId];
        } catch (Throwable $e) {
            Log::warning('No se pudo sincronizar DJIBR con CORE', ['modelo_id' => $modeloId,
                'clase' => get_class($e)]);
            return ['ok' => false, 'message' => 'Guardado en DJIBR. Sincronización CORE pendiente.'];
        }
    }

    /** Sincroniza pendientes sin modificar la estructura ni eliminar registros históricos. */
    public function pendientes(int $limite = 30): array
    {
        $ids = DB::table('djibr_modelos_operativos')
            ->where(function ($query) {
                $query->whereNull('sincronizado_at')
                    ->orWhereColumn('updated_at', '>', 'sincronizado_at');
            })
            ->orderBy('id')->limit($limite)->pluck('id');
        $ok = 0;
        $fail = 0;
        foreach ($ids as $id) {
            $result = $this->publicar((int) $id);
            if ($result['ok']) $ok++; else $fail++;
        }
        return ['total' => $ids->count(), 'correctos' => $ok, 'pendientes' => $fail];
    }
}
