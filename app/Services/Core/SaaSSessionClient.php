<?php

namespace App\Services\Core;

use Illuminate\Support\Facades\Http;

/** Cliente de vigencia SSO; no renueva tickets ni concede permisos localmente. */
final class SaaSSessionClient
{
    public const VALID = 'valid';
    public const REVOKED = 'revoked';
    public const UNAVAILABLE = 'unavailable';
    private const PATH = '/api/core/sso/vigencia';

    public function check(int $sessionId, int $userId, int $entityId, int $systemId, string $fingerprint): string
    {
        if (min($sessionId, $userId, $entityId, $systemId) <= 0 || !preg_match('/^[a-f0-9]{64}$/D', $fingerprint)) {
            return self::REVOKED;
        }
        $slug = (string) config('saas_session.system', '');
        $keyConfig = (string) config('saas_session.key_config', '');
        $key = $keyConfig === '' ? '' : (string) config($keyConfig, '');
        $url = (string) config('saas_session.url', '');
        $parts = parse_url($url);
        $scheme = is_array($parts) ? ($parts['scheme'] ?? '') : '';
        if (!in_array($slug, ['compliance','gia','djibr','integridad'], true) || strlen($key) < 32
            || !is_array($parts) || empty($parts['host']) || ($parts['path'] ?? '') !== self::PATH
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || ($scheme !== 'https' && !($scheme === 'http' && app()->environment('testing')))) {
            return self::UNAVAILABLE;
        }
        try {
            $body = json_encode(['session_id'=>$sessionId,'user_id'=>$userId,'entity_id'=>$entityId,'system_id'=>$systemId,'fingerprint'=>$fingerprint], JSON_THROW_ON_ERROR);
            $ts = (string) time();
            $nonce = bin2hex(random_bytes(16));
            $message = implode("\n", ['cumplio-sso-vigencia-v1','POST',self::PATH,$slug,$ts,$nonce,hash('sha256',$body)]);
            $caBundle = (string) config('saas_session.ca_bundle', '');
            $verify = $caBundle === '' ? true : $caBundle;
            $response = Http::withOptions(['allow_redirects'=>false, 'verify'=>$verify])
                ->connectTimeout(1)->timeout(2)->acceptJson()->withHeaders([
                    'X-Cumplio-System'=>$slug,'X-Cumplio-Timestamp'=>$ts,'X-Cumplio-Nonce'=>$nonce,
                    'X-Cumplio-Signature'=>hash_hmac('sha256',$message,$key),
                ])->withBody($body,'application/json')->post($url);
            $data = $response->json();
            if ($response->status() === 200 && is_array($data) && count($data) === 1 && ($data['valid'] ?? null) === true) {
                return self::VALID;
            }
            if ($response->status() === 403 && is_array($data) && count($data) === 1 && ($data['valid'] ?? null) === false) {
                return self::REVOKED;
            }
        } catch (\Throwable) {
            // No habilitar por fallo de transporte, certificado, JSON ni configuración.
        }
        return self::UNAVAILABLE;
    }
}
