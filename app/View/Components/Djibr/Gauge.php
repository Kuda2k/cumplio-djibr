<?php

namespace App\View\Components\Djibr;

use App\Djibr\Calc\Oportunidad;
use App\Djibr\Panel\GaugeSegmentos;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/** Gauge de 16 segmentos (PLAN §9.2.6). Sin dato: "—" y todos los segmentos vacíos. */
class Gauge extends Component
{
    /** @var list<array{indice: int, lleno: bool, color: string, d: string}> */
    public array $segmentos;

    public string $etiqueta;

    public string $tema;

    public int $grosor = GaugeSegmentos::GROSOR;

    public function __construct(public ?float $pct, public ?int $valor, Oportunidad $op, public bool $premium = false)
    {
        $this->segmentos = GaugeSegmentos::calcular($pct, $op);
        $this->etiqueta = $valor === null ? '—' : (string) $valor;
        $this->tema = $op->slug();
    }

    public function render(): View
    {
        return view('components.djibr.gauge');
    }
}
