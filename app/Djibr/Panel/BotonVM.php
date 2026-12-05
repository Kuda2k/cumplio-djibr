<?php

namespace App\Djibr\Panel;

final readonly class BotonVM
{
    /**
     * @param  string  $tipo  monitoreo | correctivo | preventivo | isci
     * @param  string  $valor  número que va dentro del ícono ("P.13" en ISCI)
     * @param  string  $variante  normal | preventivo | isci
     * @param  string  $posicion  izq | centro | der
     */
    public function __construct(
        public string $tipo,
        public string $valor,
        public string $rotulo,
        public ?string $href,
        public string $variante,
        public string $posicion,
    ) {}
}
