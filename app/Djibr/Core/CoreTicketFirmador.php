<?php

namespace App\Djibr\Core;

use Illuminate\Support\Str;

/**
 * Firma un ticket con el MISMO algoritmo del CORE (CoreContextIssuer.php:28-53): mismos claims y orden, JSON sin
 * escapar `/` ni Unicode, HMAC-SHA256 binario sobre `v1.<payload>` y base64url sin relleno.
 * Solo para desarrollo y pruebas (`djibr:ticket`); el CORE de verdad emite sus propios tickets. A diferencia del CORE,
 * no filtra el `ctx`, para poder probar los campos nuevos que DJIBR pide (usuario_nombre, entidad_siglas, anios_habilitados).
 * tests/Contract/CoreIssuerContractTest.php comprueba que ambos producen lo mismo.
 */
final class CoreTicketFirmador
{
    /** @param array<string, mixed> $ctx */
    public function emitir(string $clave, int $entidadId, int $usuarioId, int $sistemaId, array $ctx, int $ttl = 120, ?int $ahora = null, ?string $jti = null): string
    {
        $ttl = max(30, min(600, $ttl));
        $ahora ??= time();

        $payload = [
            'v' => 1,
            'iss' => (string) config('djibr.core.issuer'),
            'aud' => 'djibr',
            'sub' => $usuarioId,
            'entidad_id' => $entidadId,
            'sistema_id' => $sistemaId,
            'iat' => $ahora,
            'exp' => $ahora + $ttl,
            'jti' => $jti ?? Str::uuid()->toString(),
            'ctx' => $ctx,
        ];

        $cuerpo = Base64Url::codificar(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $entrada = 'v1.'.$cuerpo;

        return $entrada.'.'.Base64Url::codificar(hash_hmac('sha256', $entrada, $clave, true));
    }
}
