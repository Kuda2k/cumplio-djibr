<?php

namespace App\Djibr\Calc;

use App\Models\Registro;
use Carbon\CarbonImmutable;

/** Plazo de presentación: 15 días hábiles (Ley 31227, PLAN §6.4 y §6.5). */
final class PlazoCalculator
{
    public const DIAS_HABILES = 15;

    public function __construct(private readonly CalendarioHabil $calendario) {}

    /**
     * INICIO: 15 días hábiles después de fecha_inicio. CESE: después de fecha_cese.
     * PERIÓDICA, REGLA ÚNICA F13: cumplido UN AÑO CALENDARIO desde fecha_inicio,
     * se abre un plazo de 15 días HÁBILES para declarar. Cada año reportado posterior
     * al primero usa el cumplimiento anual correspondiente a ese año (no la fecha
     * de corte del Excel). El día hábil 15 vence; el hábil 16 genera retraso -1.
     * Feriados generales y por entidad se consultan en cada reporte; referencia hoy Lima.
     * Nunca generar obligación periódica antes de cumplirse el primer año.
     */
    public function plazo(Registro $r, int $anioBloque): ?CarbonImmutable
    {
        $base = $this->fechaBase($r, $anioBloque);

        return $base === null ? null : $this->calendario->workday($base, self::DIAS_HABILES);
    }

    /**
     * REGLA UNICA DJIBR F12 - OBLIGATORIA (Inicio, Periodica y Cese):
     * 1. El plazo vence al finalizar el dia habil 15, contado desde el dia SIGUIENTE
     *    a la fecha base (WORKDAY.INTL). En el dia habil 15 el retraso es CERO.
     * 2. El primer dia de retraso es el dia habil 16: se representa -1 (convencion
     *    actual del reporte); los dias inhábiles intermedios NO suman retraso.
     * 3. Los feriados nacionales administrados en DJIBR + los de la entidad se unen,
     *    excluyen sabados/domingos y se vuelven a consultar por reporte.
     * 4. La fecha de corte del Excel NO interviene. La referencia es la fecha actual
     *    institucional America/Lima, suministrada por CorrectivoQuery.
     * 5. No modificar registros ni fechas originales importadas.
     */
    public function dias(Registro $r, CarbonImmutable $ref, int $anioBloque): DiasPlazo
    {
        return $this->diasDesdePlazo(
            $this->plazo($r, $anioBloque),
            $this->fechaBase($r, $anioBloque),
            $ref,
            $r->estado->yaPresento()
        );
    }

    /**
     * Núcleo puro y comprobable de la regla única; recibe fechas y nunca consulta el Excel.
     * La cuenta es inclusiva en los días hábiles posteriores a la referencia,
     * por eso no se añade ni resta 1 de forma arbitraria al resultado.
     */
    public function diasDesdePlazo(
        ?CarbonImmutable $plazo,
        ?CarbonImmutable $base,
        CarbonImmutable $ref,
        bool $yaPresento = false
    ): DiasPlazo {
        if ($plazo === null || $base === null || $yaPresento) {
            return new DiasPlazo($plazo, null, null);
        }

        $hoy = $ref->startOfDay();
        if ($hoy < $base->startOfDay()) {
            // La obligación aún no inicia; no inventamos días de retraso.
            return new DiasPlazo($plazo, null, null);
        }

        $vencimiento = $plazo->startOfDay();
        if ($hoy <= $vencimiento) {
            // Se excluye hoy: el día hábil 15 debe tener 0 días pendientes.
            $pendientes = $this->calendario->networkdays($hoy->addDay(), $vencimiento);
            return new DiasPlazo($plazo, max(0, $pendientes), null);
        }

        // Desde el día siguiente al 15 hasta hoy, solo días hábiles:
        // 16.º hábil = -1; en feriados o fines de semana la cifra no aumenta.
        $transcurridos = $this->calendario->networkdays($vencimiento->addDay(), $hoy);
        if ($transcurridos <= 0) {
            return new DiasPlazo($plazo, 0, null);
        }

        return new DiasPlazo($plazo, null, -$transcurridos);
    }

    private function fechaBase(Registro $r, int $anioBloque): ?CarbonImmutable
    {
        return match ($r->oportunidad) {
            Oportunidad::INICIO => $r->fecha_inicio,
            Oportunidad::CESE => $r->fecha_cese,
            Oportunidad::PERIODICA => $this->fechaBasePeriodica($r, $anioBloque),
        };
    }

    /**
     * REGLA ÚNICA F13 – DJIBR PERIÓDICA (por año consultado):
     * 1. El primer plazo solo nace una vez transcurrido UN AÑO CALENDARIO de inicio.
     * 2. En el año de reporte, el inicio del plazo es el cumplimiento anual correspondiente.
     * 3. El día hábil 1 empieza al día siguiente de dicho cumplimiento; el 15 vence.
     * 4. El día hábil 16 marca retraso -1. Se excluyen fines de semana y ambos feriados.
     * 5. Fecha de corte de carga es metadato, NUNCA referencia de tiempo.
     * La semántica de 29/02 sigue la regla ya existente ExcelDate::date (sin cambiarla).
     */
    private function fechaBasePeriodica(Registro $r, int $anioBloque): ?CarbonImmutable
    {
        $inicio = $r->fecha_inicio;
        if ($inicio === null || $anioBloque <= $inicio->year) {
            return null;
        }

        return ExcelDate::date($anioBloque, $inicio->month, $inicio->day);
    }

}
