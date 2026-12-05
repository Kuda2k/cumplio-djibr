<?php

namespace App\Djibr\Core;

use App\Models\TicketUsado;
use JsonException;
use RuntimeException;

/** SSO administrativo exclusivo DJIBR. No concede contexto institucional ni acceso Web Usuario. */
final class AdminTicketVerifier
{
    /** @return array{usuario_id:int,vence_at:int} */
    public function verificar(string $token): array
    {
        $key = (string) config('djibr.core.key');
        if (strlen($key) < 32 || strlen($token) > 8192) {
            throw new RuntimeException('Ticket administrativo invalido');
        }
        $partes = explode('.', $token);
        if (count($partes) !== 3 || $partes[0] !== 'v1') {
            throw new RuntimeException('Ticket administrativo invalido');
        }
        [, $cuerpo, $firma] = $partes;
        $esperada = Base64Url::codificar(hash_hmac('sha256', 'v1.'.$cuerpo, $key, true));
        if (! hash_equals($esperada, $firma)) {
            throw new RuntimeException('Firma administrativa invalida');
        }
        $datos = Base64Url::decodificar($cuerpo);
        try {
            $p = $datos === null ? null : json_decode($datos, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $p = null;
        }
        if (! is_array($p) || array_is_list($p)
            || ($p['v'] ?? null) !== 1
            || ($p['iss'] ?? null) !== config('djibr.core.issuer')
            || ($p['aud'] ?? null) !== 'djibr'
            || ($p['scope'] ?? null) !== 'core:djibr:administracion'
            || ($p['core_role'] ?? null) !== 'SUPER'
            || !is_int($p['sub'] ?? null) || $p['sub'] <= 0
            || !is_int($p['iat'] ?? null) || !is_int($p['exp'] ?? null)
            || !is_string($p['jti'] ?? null) || strlen($p['jti']) < 8 || strlen($p['jti']) > 64
            || $p['iat'] > time()+30 || $p['exp'] < time()-30
            || $p['exp'] <= $p['iat'] || $p['exp']-$p['iat'] > 120) {
            throw new RuntimeException('Claims administrativos invalidos');
        }
        $insertados = TicketUsado::query()->insertOrIgnore([
            'jti' => $p['jti'],
            'entidad_id' => 0, // Scope central sin entidad; no se crea ninguna entidad ficticia.
            'usuario_core_id' => $p['sub'],
            'exp' => date('c', $p['exp']),
            'usado_at' => now()->toIso8601String(),
        ]);
        if ($insertados !== 1) {
            throw new RuntimeException('Ticket administrativo reutilizado');
        }
        return ['usuario_id' => $p['sub'], 'vence_at' => time() + 1800];
    }
}
