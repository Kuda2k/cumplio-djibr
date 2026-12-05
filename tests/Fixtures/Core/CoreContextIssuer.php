<?php

/*
 * COPIA LITERAL del emisor de tickets del CORE para la prueba de contrato (PLAN §13.4). NO se edita a mano: si el CORE
 * cambia, se vuelve a copiar y la prueba dice qué se rompió.
 *
 * Origen : Core2.Oct.26/app/Core/Services/CoreContextIssuer.php (commit eb6fd76 del CORE)
 * SHA-256: 6154ba36978d93d387148bbdac28214c5cf14f05bd9d77277c32de938de5ccb9 (del archivo original)
 *
 * ÚNICOS CAMBIOS respecto del original (cada uno marcado en el código con «CAMBIO DJIBR»):
 *  1. `namespace` App\Core\Services → Tests\Fixtures\Core.
 *  2. Las 9 llamadas a `config('core_context....')` del CORE se reemplazaron por `$this->config('core_context....')`,
 *     un método nuevo respaldado por un arreglo que recibe el constructor (el CORE lee config/core_context.php).
 *  3. El constructor y el método `config()` son nuevos (no existen en el original).
 *  Nada más: ni la lógica de firma ni la lista blanca de `sanitizeContext()` se tocaron.
 */

namespace Tests\Fixtures\Core; // CAMBIO DJIBR (1): namespace

use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class CoreContextIssuer
{
    // CAMBIO DJIBR (3): el CORE lee config/core_context.php; aquí se recibe un arreglo con las mismas claves.
    /** @param array<string, mixed> $configuracion */
    public function __construct(private readonly array $configuracion = []) {}

    // CAMBIO DJIBR (3): reemplazo de config(): admite claves con puntos ("core_context.systems.djibr.key").
    private function config(string $clave, mixed $porDefecto = null): mixed
    {
        return Arr::get($this->configuracion, $clave, $porDefecto);
    }

    public function issue(
        string $systemSlug,
        int $entityId,
        int $userId,
        int $systemId,
        array $context = []
    ): ?string {
        $slug = Str::lower(trim($systemSlug));

        if ($slug === '' || $entityId <= 0 || $userId <= 0 || $systemId <= 0) {
            return null;
        }

        $key = (string) $this->config("core_context.systems.{$slug}.key", '') /* CAMBIO DJIBR (2) */;

        if ($key === '') {
            return null;
        }

        $ttl = max(30, min(600, (int) $this->config('core_context.ttl_seconds', 120) /* CAMBIO DJIBR (2) */));
        $now = now()->timestamp;

        $payload = [
            'v' => 1,
            'iss' => (string) $this->config('core_context.issuer', 'cumplio-core') /* CAMBIO DJIBR (2) */,
            'aud' => $slug,
            'sub' => $userId,
            'entidad_id' => $entityId,
            'sistema_id' => $systemId,
            'iat' => $now,
            'exp' => $now + $ttl,
            'jti' => Str::uuid()->toString(),
            'ctx' => $this->sanitizeContext($context),
        ];

        $json = json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        $encodedPayload = $this->base64UrlEncode($json);
        $signingInput = 'v1.'.$encodedPayload;
        $signature = hash_hmac('sha256', $signingInput, $key, true);

        return $signingInput.'.'.$this->base64UrlEncode($signature);
    }

    /** Ticket exclusivo de administracion central, sin entidad operativa ficticia. */
    public function issueComplianceSuperadmin(int $userId): ?string
    {
        if ($userId <= 0) {
            return null;
        }
        $key = (string) $this->config('core_context.systems.compliance.key', '') /* CAMBIO DJIBR (2) */;
        if (strlen($key) < 32) {
            return null;
        }
        $now = now()->timestamp;
        $ttl = max(30, min(120, (int) $this->config('core_context.ttl_seconds', 120) /* CAMBIO DJIBR (2) */));
        $payload = [
            'v' => 1,
            'iss' => (string) $this->config('core_context.issuer', 'cumplio-core') /* CAMBIO DJIBR (2) */,
            'aud' => 'compliance',
            'sub' => $userId,
            'scope' => 'core:compliance:modelos:eliminar',
            'core_role' => 'SUPER',
            'iat' => $now,
            'exp' => $now + $ttl,
            'jti' => Str::uuid()->toString(),
        ];
        $encoded = $this->base64UrlEncode(json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ));
        $input = 'v1.'.$encoded;

        return $input.'.'.$this->base64UrlEncode(hash_hmac('sha256', $input, $key, true));
    }

    /** Ticket administrativo de corta duraciÃ³n para Integridad; no representa entidad operativa. */
    public function issueIntegridadSuperadmin(int $userId): ?string
    {
        if ($userId <= 0) {
            return null;
        }

        $key = (string) $this->config('core_context.systems.integridad.key', '') /* CAMBIO DJIBR (2) */;
        if (strlen($key) < 32) {
            return null;
        }

        $now = now()->timestamp;
        $ttl = max(30, min(120, (int) $this->config('core_context.ttl_seconds', 120) /* CAMBIO DJIBR (2) */));
        $payload = [
            'v' => 1,
            'iss' => (string) $this->config('core_context.issuer', 'cumplio-core') /* CAMBIO DJIBR (2) */,
            'aud' => 'integridad',
            'sub' => $userId,
            'scope' => 'core:integridad:administracion',
            'core_role' => 'SUPER',
            'iat' => $now,
            'exp' => $now + $ttl,
            'jti' => Str::uuid()->toString(),
        ];

        $encoded = $this->base64UrlEncode(json_encode(
            $payload,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ));
        $input = 'v1.'.$encoded;

        return $input.'.'.$this->base64UrlEncode(
            hash_hmac('sha256', $input, $key, true)
        );
    }

    private function sanitizeContext(array $context): array
    {
        $allowed = [
            'tipo_entidad',
            'nivel_gobierno',
            'entidad_nombre',
            'entidad_logo_url',
            'titular',
            'titular_cargo',
            'funcionario_responsable',
            'funcionario_responsable_cargo',
            'operador',
            'version_sistema',
            'perfil_codigo',
            'perfil_nombre',
            'nivel_acceso_id',
            'nivel_acceso_nombre',
            'rol_codigo',
            'rol_nombre',
            'cumplimiento_id',
            'modelo_operativo',
            'modelo_operativo_nombre',
            'permisos',
        ];

        $clean = [];

        foreach ($allowed as $key) {
            if (array_key_exists($key, $context)) {
                $clean[$key] = $context[$key];
            }
        }

        return $clean;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
