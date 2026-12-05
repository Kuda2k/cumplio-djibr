<?php

namespace App\Djibr\Data;

/** Lo que el modal muestra al terminar una carga: resumen (PLAN §7.4) o errores (§7.3). */
final readonly class ResultadoCargaVM
{
    /**
     * @param  ?array{titulo?: string, registros: int, corte: string, oportunidades: array<string, int>, estados: array<string, int>}  $resumen
     * @param  list<string>  $advertencias
     * @param  list<string>  $errores
     */
    public function __construct(
        public ?array $resumen = null,
        public array $advertencias = [],
        public array $errores = [],
    ) {}

    /** @return array{resumen: ?array<string, mixed>, advertencias: list<string>, errores: list<string>} */
    public function toArray(): array
    {
        return ['resumen' => $this->resumen, 'advertencias' => $this->advertencias, 'errores' => $this->errores];
    }

    public static function desdeArray(mixed $datos): ?self
    {
        if (! is_array($datos)) {
            return null;
        }

        return new self($datos['resumen'] ?? null, $datos['advertencias'] ?? [], $datos['errores'] ?? []);
    }
}
