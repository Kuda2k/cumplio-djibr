<?php

namespace App\Djibr\Import;

/** El archivo subido ya copiado al disco privado: lo que `CargaImporter::guardar()` necesita saber de él. */
final readonly class ArchivoGuardado
{
    public function __construct(
        public string $rutaInterna,
        public string $nombreOriginal,
        public string $sha256,
        public int $bytes,
    ) {}
}
