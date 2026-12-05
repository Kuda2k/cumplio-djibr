<?php

namespace App\Djibr\Calc;

use App\Models\Feriado;
use Carbon\CarbonImmutable;

/**
 * Días hábiles: réplica de `WORKDAY.INTL` y `NETWORKDAYS.INTL` de Excel con fin de semana 1 (sábado y domingo).
 * Hábil = lunes a viernes y no feriado (PLAN §6.3).
 */
final class CalendarioHabil
{
    /** @var array<string, true> */
    private array $feriados;

    /** Feriados que caen de lunes a viernes (los de sábado o domingo no restan nada), ordenados, como `Y-m-d`. */
    private array $feriadosEntreSemana;

    /** @param iterable<string> $feriadosYmd fechas `Y-m-d` */
    public function __construct(iterable $feriadosYmd = [])
    {
        $this->feriados = [];

        foreach ($feriadosYmd as $fecha) {
            $this->feriados[$fecha] = true;
        }

        $this->feriadosEntreSemana = array_values(array_filter(array_keys($this->feriados), fn (string $f) => (int) date('N', (int) strtotime($f.' 12:00:00 UTC')) <= 5));
        sort($this->feriadosEntreSemana);
    }

    /** Feriados globales (`entidad_id` nulo) más los de la entidad. Siempre filtra por entidad_id. */
    public static function paraEntidad(int $entidadId): self
    {
        $fechas = Feriado::withoutGlobalScopes()
            ->where(fn ($q) => $q->whereNull('entidad_id')->orWhere('entidad_id', $entidadId))
            ->pluck('fecha')
            ->map(fn ($f) => $f->toDateString());

        return new self($fechas);
    }

    public function esHabil(CarbonImmutable $d): bool
    {
        return $d->dayOfWeekIso <= 5 && ! isset($this->feriados[$d->toDateString()]);
    }

    /** `WORKDAY.INTL(inicio, n, 1, feriados)`: avanza `$n` días hábiles; el día de inicio NO cuenta. */
    public function workday(CarbonImmutable $inicio, int $n = 15): CarbonImmutable
    {
        $d = $inicio->startOfDay();
        $contados = 0;

        while ($contados < $n) {
            $d = $d->addDay();

            if ($this->esHabil($d)) {
                $contados++;
            }
        }

        return $d;
    }

    /** `NETWORKDAYS.INTL(a, b, 1, feriados)`: inclusivo en ambos extremos; en negativo si `b < a`. */
    public function networkdays(CarbonImmutable $a, CarbonImmutable $b): int
    {
        $a = $a->startOfDay();
        $b = $b->startOfDay();
        $signo = 1;

        if ($b < $a) {
            [$a, $b, $signo] = [$b, $a, -1];
        }

        // Aritmética en vez de recorrer día por día: con miles de filas y plazos de años atrás, el recorrido tardaba
        // decenas de segundos. Semanas completas × 5, más los días sueltos, menos los feriados entre semana del rango.
        $dias = intdiv($b->getTimestamp() - $a->getTimestamp() + 3600, 86400) + 1; // +3600: tolera un cambio de hora
        $n = intdiv($dias, 7) * 5;

        for ($d = $a->addDays(intdiv($dias, 7) * 7), $resto = $dias % 7; $resto > 0; $resto--, $d = $d->addDay()) {
            $n += $d->dayOfWeekIso <= 5 ? 1 : 0;
        }

        $desde = $a->toDateString();
        $hasta = $b->toDateString();

        foreach ($this->feriadosEntreSemana as $feriado) {
            if ($feriado >= $desde && $feriado <= $hasta) {
                $n--;
            }
        }

        return $signo * $n;
    }
}
