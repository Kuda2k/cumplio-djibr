<?php

namespace App\Djibr\Import;

/** Un error de validación del reporte, con el código y el mensaje de PLAN §7.3. Nunca lleva datos de una fila. */
final readonly class ErrorCarga
{
    public function __construct(
        public string $codigo,
        public string $mensaje,
        public ?int $fila = null,
        public ?string $columna = null,
    ) {}

    /** @return array{codigo: string, mensaje: string, fila: ?int, columna: ?string} */
    public function toArray(): array
    {
        return ['codigo' => $this->codigo, 'mensaje' => $this->mensaje, 'fila' => $this->fila, 'columna' => $this->columna];
    }
}
