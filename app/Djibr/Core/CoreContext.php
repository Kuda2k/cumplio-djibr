<?php

namespace App\Djibr\Core;

/**
 * Contexto que el CORE firma en el ticket (PLAN §8.1) y que DJIBR guarda en sesión como `djibr.ctx`.
 */
final readonly class CoreContext
{
    /**
     * @param  array<string, mixed>  $ctx  claves de la lista blanca de PLAN §2.2
     */
    public function __construct(
        public int $usuarioId,
        public int $entidadId,
        public int $sistemaId,
        public int $exp,
        public string $jti,
        public array $ctx = [],
    ) {}

    /**
     * Forma en que viaja en la sesión: `session.serialization` es `json` (no se permiten objetos PHP), así que se guarda
     * un arreglo y se reconstruye al leer ({@see ContextoSesion::contexto()}).
     *
     * @return array<string, mixed>
     */
    public function aArreglo(): array
    {
        return [
            'usuario_id' => $this->usuarioId,
            'entidad_id' => $this->entidadId,
            'sistema_id' => $this->sistemaId,
            'exp' => $this->exp,
            'jti' => $this->jti,
            'ctx' => $this->ctx,
        ];
    }

    /** @return ?self null si el arreglo no es una sesión de DJIBR válida */
    public static function desdeArreglo(mixed $datos): ?self
    {
        if (! is_array($datos)) {
            return null;
        }

        foreach (['usuario_id', 'entidad_id', 'sistema_id', 'exp'] as $campo) {
            if (! is_int($datos[$campo] ?? null)) {
                return null;
            }
        }

        if (! is_string($datos['jti'] ?? null) || ! is_array($datos['ctx'] ?? null)) {
            return null;
        }

        return new self($datos['usuario_id'], $datos['entidad_id'], $datos['sistema_id'], $datos['exp'], $datos['jti'], $datos['ctx']);
    }
}
