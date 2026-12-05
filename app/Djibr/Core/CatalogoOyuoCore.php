<?php
namespace App\Djibr\Core;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/** Contrato de sólo lectura a CORE. Nunca confía en IDs procedentes del navegador. */
final class CatalogoOyuoCore
{
    /**
     * Cache exclusiva de lectura, aislada por entidad; no contiene tokens ni información de sesión.
     * No usar este método para escrituras: una vinculación debe validar contra CORE en vivo.
     */
    public function obtenerParaLectura(int $entidadId): array
    {
        if ($entidadId < 1) { throw new RuntimeException('Entidad inválida.'); }
        return Cache::remember('djibr:oyuo:catalogo:lectura:v1:entidad:'.$entidadId, 30,
            fn (): array => $this->obtener($entidadId));
    }

    public function obtener(int $entidadId): array
    {
        if ($entidadId < 1) { throw new RuntimeException('Entidad inválida.'); }
        $keyFile = storage_path('app/private/cumplio_djibr_oyuo_bridge.key');
        $urlFile = storage_path('app/private/cumplio_djibr_oyuo_bridge_url.txt');
        $hostFile = storage_path('app/private/cumplio_djibr_oyuo_bridge_host.txt');
        $key = is_readable($keyFile) ? trim((string) file_get_contents($keyFile)) : '';
        $url = is_readable($urlFile) ? trim((string) file_get_contents($urlFile)) : '';
        if (!preg_match('/^[a-f0-9]{64}$/',$key) || !preg_match('~^https?://[^\\s]+/internal/djibr/oyuo-catalogo$~',$url)) {
            throw new RuntimeException('El catálogo CORE aún no tiene una conexión configurada.');
        }
        $host = is_readable($hostFile) ? trim((string)file_get_contents($hostFile)) : '';
        $ts = time();
        $sig = hash_hmac('sha256', "oyuo-v1\n{$ts}\n{$entidadId}", hex2bin($key));
        try {
            $response = Http::acceptJson()->timeout(6)->withHeaders([
                'X-Oyuo-Time'=>(string)$ts,'X-Oyuo-Signature'=>$sig,
                'Host' => $host !== '' ? $host : (parse_url($url, PHP_URL_HOST) ?: 'core.test'),
            ])->get($url, ['entidad'=>$entidadId]);
        } catch (\Throwable $e) {
            throw new RuntimeException('No se pudo consultar el catálogo institucional CORE.', 0, $e);
        }
        if (!$response->successful() || $response->json('ok') !== true
            || (int)$response->json('entidad_id') !== $entidadId || !is_array($response->json('rows'))) {
            throw new RuntimeException('CORE rechazó la consulta institucional.');
        }
        $salida=[];
        foreach ($response->json('rows') as $row) {
            if (!is_array($row) || !filter_var($row['id'] ?? null, FILTER_VALIDATE_INT)
                || !is_string($row['nombre'] ?? null)) { throw new RuntimeException('Respuesta de catálogo inválida.'); }
            $id=(int)$row['id'];
            if ($id<=0 || isset($salida[$id])) { throw new RuntimeException('Respuesta duplicada de CORE.'); }
            // R114: CORE ya entrega el cargo oficial. No descartarlo: el
            // vinculador automático necesita validar su equivalencia exacta.
            if (!array_key_exists('cargo', $row) || !is_string($row['cargo'])) {
                throw new RuntimeException('Respuesta de CORE sin cargo oficial válido.');
            }
            $salida[$id] = ['id'=>$id,'nombre'=>$row['nombre'],'cargo'=>$row['cargo']];
        }
        return $salida;
    }
}
