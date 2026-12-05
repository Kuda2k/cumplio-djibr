<?php

namespace App\Djibr\Data;

use DateTimeImmutable;

final readonly class FeriadoVM
{
    public function __construct(
        public ?int $id,
        public DateTimeImmutable $fecha,
        public string $tipo,
        public string $motivo,
        public bool $global,
        public bool $editable,
    ) {}

    public function origen(): string
    {
        return $this->global ? 'Global' : 'Entidad';
    }
}
