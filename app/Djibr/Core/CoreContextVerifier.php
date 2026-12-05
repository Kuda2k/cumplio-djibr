<?php

namespace App\Djibr\Core;

use App\Models\TicketUsado;
use JsonException;

/**
 * Verifica el ticket `v1.<payload b64url>.<firma b64url>` que firma el CORE (PLAN §8.1; formato confirmado contra
 * CoreContextIssuer.php, ver docs/NOTAS_CORE.md). Cada fallo lanza {@see TicketInvalidoException} con un motivo.
 */
final class CoreContextVerifier
{
    private const MAX_BYTES = 8192;

    private const HOLGURA = 30;

    private const TTL_MAXIMO = 600;

    /** Claves de `ctx` que se aceptan: lista blanca del CORE (CoreContextIssuer.php:126-147) más las tres que DJIBR pide. */
    private const CTX_TEXTO = [
        'tipo_entidad', 'nivel_gobierno', 'entidad_nombre', 'entidad_logo_url', 'titular', 'titular_cargo',
        'funcionario_responsable', 'funcionario_responsable_cargo', 'operador', 'version_sistema', 'perfil_codigo',
        'perfil_nombre', 'nivel_acceso_nombre', 'rol_codigo', 'rol_nombre', 'modelo_operativo', 'modelo_operativo_nombre',
        'usuario_nombre', 'entidad_siglas',
    ];

    private const CTX_ENTERO = ['nivel_acceso_id', 'cumplimiento_id'];

    public function verify(string $token): CoreContext
    {
        $clave = (string) config('djibr.core.key');

        if ($clave === '') {
            throw new TicketInvalidoException(TicketInvalidoException::SIN_CLAVE);
        }

        if (strlen($token) > self::MAX_BYTES) {
            throw new TicketInvalidoException(TicketInvalidoException::TAMANO);
        }

        $partes = explode('.', $token);

        if (count($partes) !== 3 || $partes[0] !== 'v1') {
            throw new TicketInvalidoException(TicketInvalidoException::MALFORMADO);
        }

        [, $cuerpo, $firma] = $partes;

        $esperada = Base64Url::codificar(hash_hmac('sha256', 'v1.'.$cuerpo, $clave, (bool) config('djibr.core.firma_binaria')));

        if (! hash_equals($esperada, $firma)) {
            throw new TicketInvalidoException(TicketInvalidoException::FIRMA);
        }

        $payload = $this->payload($cuerpo);
        $this->validar($payload);
        $this->marcarUsado($payload);

        return new CoreContext(
            usuarioId: $payload['sub'],
            entidadId: $payload['entidad_id'],
            sistemaId: $payload['sistema_id'],
            exp: $payload['exp'],
            jti: $payload['jti'],
            ctx: $this->sanear($payload['ctx'] ?? []),
        );
    }

    /** @return array<string, mixed> */
    private function payload(string $cuerpo): array
    {
        $json = Base64Url::decodificar($cuerpo);

        try {
            $payload = $json === null ? null : json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $payload = null;
        }

        if (! is_array($payload) || array_is_list($payload)) {
            throw new TicketInvalidoException(TicketInvalidoException::MALFORMADO);
        }

        return $payload;
    }

    /** @param array<string, mixed> $p */
    private function validar(array $p): void
    {
        if (($p['v'] ?? null) !== 1) {
            throw new TicketInvalidoException(TicketInvalidoException::VERSION);
        }

        if (($p['iss'] ?? null) !== config('djibr.core.issuer')) {
            throw new TicketInvalidoException(TicketInvalidoException::EMISOR);
        }

        if (($p['aud'] ?? null) !== 'djibr') {
            throw new TicketInvalidoException(TicketInvalidoException::AUDIENCIA);
        }

        foreach (['sub', 'entidad_id', 'sistema_id', 'iat', 'exp'] as $campo) {
            if (! is_int($p[$campo] ?? null) || $p[$campo] <= 0) {
                throw new TicketInvalidoException(TicketInvalidoException::CLAIMS);
            }
        }

        if (! is_string($p['jti'] ?? null) || $p['jti'] === '' || strlen($p['jti']) > 64) {
            throw new TicketInvalidoException(TicketInvalidoException::CLAIMS);
        }

        if (isset($p['ctx']) && ! is_array($p['ctx'])) {
            throw new TicketInvalidoException(TicketInvalidoException::CLAIMS);
        }

        $ahora = time();

        if ($p['exp'] < $ahora - self::HOLGURA) {
            throw new TicketInvalidoException(TicketInvalidoException::VENCIDO);
        }

        if ($p['iat'] > $ahora + self::HOLGURA || $p['exp'] - $p['iat'] > self::TTL_MAXIMO || $p['exp'] <= $p['iat']) {
            throw new TicketInvalidoException(TicketInvalidoException::TTL);
        }
    }

    /**
     * Anti-replay: la clave primaria es el `jti` y el INSERT es `ON CONFLICT DO NOTHING`: si dos peticiones llegan a
     * la vez, solo una inserta (y no se aborta ninguna transacción de PostgreSQL por un duplicado).
     *
     * @param  array<string, mixed>  $p
     */
    private function marcarUsado(array $p): void
    {
        $insertados = TicketUsado::query()->insertOrIgnore([
            'jti' => $p['jti'],
            'entidad_id' => $p['entidad_id'],
            'usuario_core_id' => $p['sub'],
            'exp' => date('c', $p['exp']),
            'usado_at' => now()->toIso8601String(),
        ]);

        if ($insertados === 0) {
            throw new TicketReutilizadoException;
        }
    }

    /**
     * Solo la lista blanca; textos recortados a 255 y sin caracteres de control; `permisos` a booleanos;
     * `anios_habilitados` a enteros. Lo demás se descarta.
     *
     * @param  array<string, mixed>  $ctx
     * @return array<string, mixed>
     */
    private function sanear(array $ctx): array
    {
        $limpio = [];

        foreach (self::CTX_TEXTO as $clave) {
            $valor = $ctx[$clave] ?? null;

            if (is_string($valor) && ($texto = trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', $valor) ?? '')) !== '') {
                $limpio[$clave] = mb_substr($texto, 0, 255);
            }
        }

        foreach (self::CTX_ENTERO as $clave) {
            if (isset($ctx[$clave]) && is_numeric($ctx[$clave])) {
                $limpio[$clave] = (int) $ctx[$clave];
            }
        }

        // El vínculo SSO sólo se conserva si ambos atributos firmados son válidos.
        // Los tickets anteriores continúan siendo legibles en esta fase de contrato.
        if (is_int($ctx['sesion_acceso_id'] ?? null) && $ctx['sesion_acceso_id'] > 0
            && is_string($ctx['autorizacion_huella'] ?? null)
            && preg_match('/^[a-f0-9]{64}$/D', $ctx['autorizacion_huella'])) {
            $limpio['sesion_acceso_id'] = $ctx['sesion_acceso_id'];
            $limpio['autorizacion_huella'] = $ctx['autorizacion_huella'];
        }

        if (is_array($ctx['permisos'] ?? null)) {
            $permisos = [];

            foreach ($ctx['permisos'] as $nombre => $valor) {
                if (is_string($nombre) && in_array(preg_replace('/^puede_/', '', strtolower(trim($nombre))), DjibrPermissions::CLAVES, true) && is_scalar($valor)) {
                    $permisos[strtolower(trim($nombre))] = filter_var($valor, FILTER_VALIDATE_BOOLEAN);
                }
            }

            $limpio['permisos'] = $permisos;
        }

        if (is_array($ctx['anios_habilitados'] ?? null)) {
            $anios = array_values(array_filter(
                array_map(fn ($a) => is_numeric($a) ? (int) $a : 0, array_slice($ctx['anios_habilitados'], 0, 20)),
                fn (int $a) => $a >= AniosHabilitadosResolver::ANIO_MIN && $a <= AniosHabilitadosResolver::ANIO_MAX,
            ));

            if ($anios !== []) {
                $limpio['anios_habilitados'] = $anios;
            }
        }

        return $limpio;
    }
}
