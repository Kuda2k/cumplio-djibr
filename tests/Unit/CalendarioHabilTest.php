<?php

namespace Tests\Unit;

use App\Djibr\Calc\CalendarioHabil;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** PLAN §6.3: réplica de WORKDAY.INTL y NETWORKDAYS.INTL con los feriados del seed. */
class CalendarioHabilTest extends TestCase
{
    private function calendario(): CalendarioHabil
    {
        $lineas = file(dirname(__DIR__, 2).'/referencia/feriados_seed.csv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        return new CalendarioHabil(array_map(fn ($l) => explode(',', $l)[0], array_slice($lineas, 1)));
    }

    private function d(string $ymd): CarbonImmutable
    {
        return CarbonImmutable::parse($ymd);
    }

    /** @return array<string, array{string, int, string}> */
    public static function workdays(): array
    {
        return [
            'PLAN: 04/09/2026 + 15' => ['2026-09-04', 15, '2026-09-25'],
            'PLAN: 01/09/2026 + 15' => ['2026-09-01', 15, '2026-09-22'],
            'PLAN: 16/01/2026 + 15' => ['2026-01-16', 15, '2026-02-06'],
            'PLAN: 30/10/2026 + 15 (feriados)' => ['2026-10-30', 15, '2026-11-20'],
            '0 días: es el mismo día' => ['2026-09-04', 0, '2026-09-04'],
            'el día de inicio no cuenta (viernes + 1)' => ['2026-09-04', 1, '2026-09-07'],
            'inicio en sábado' => ['2026-09-05', 1, '2026-09-07'],
            'inicio en domingo' => ['2026-09-06', 1, '2026-09-07'],
            'salta el feriado 08/10/2026' => ['2026-10-07', 1, '2026-10-09'],
        ];
    }

    #[DataProvider('workdays')]
    public function test_workday(string $inicio, int $n, string $esperado): void
    {
        $this->assertSame($esperado, $this->calendario()->workday($this->d($inicio), $n)->toDateString());
    }

    public function test_workday_por_defecto_son_15_dias(): void
    {
        $this->assertSame('2026-09-25', $this->calendario()->workday($this->d('2026-09-04'))->toDateString());
    }

    /** @return array<string, array{string, string, int}> */
    public static function networkdays(): array
    {
        return [
            'PLAN: 14/10 → 25/09 (el 08/10 es feriado)' => ['2026-10-14', '2026-09-25', -13],
            'PLAN: 14/10 → 22/09' => ['2026-10-14', '2026-09-22', -16],
            'mismo día hábil: 1' => ['2026-09-04', '2026-09-04', 1],
            'mismo sábado: 0' => ['2026-09-05', '2026-09-05', 0],
            'mismo feriado: 0' => ['2026-10-08', '2026-10-08', 0],
            'lunes a viernes inclusivo' => ['2026-09-07', '2026-09-11', 5],
            'una semana completa' => ['2026-09-07', '2026-09-13', 5],
            'inverso: negativo' => ['2026-09-11', '2026-09-07', -5],
            'viernes a lunes' => ['2026-09-04', '2026-09-07', 2],
        ];
    }

    #[DataProvider('networkdays')]
    public function test_networkdays(string $a, string $b, int $esperado): void
    {
        $this->assertSame($esperado, $this->calendario()->networkdays($this->d($a), $this->d($b)));
    }

    public function test_es_habil(): void
    {
        $c = $this->calendario();

        $this->assertTrue($c->esHabil($this->d('2026-09-04')));  // viernes
        $this->assertFalse($c->esHabil($this->d('2026-09-05'))); // sábado
        $this->assertFalse($c->esHabil($this->d('2026-09-06'))); // domingo
        $this->assertFalse($c->esHabil($this->d('2026-10-08'))); // feriado (Combate de Angamos)
        $this->assertFalse($c->esHabil($this->d('2026-01-01'))); // feriado
    }

    public function test_sin_feriados_solo_cuenta_fines_de_semana(): void
    {
        $c = new CalendarioHabil;

        $this->assertTrue($c->esHabil($this->d('2026-10-08')));
        $this->assertSame('2026-09-25', $c->workday($this->d('2026-09-04'))->toDateString());
    }

    public function test_la_hora_no_altera_el_resultado(): void
    {
        $c = $this->calendario();

        $this->assertSame('2026-09-25', $c->workday($this->d('2026-09-04 17:30:00'))->toDateString());
        $this->assertSame(-13, $c->networkdays($this->d('2026-10-14 23:59:59'), $this->d('2026-09-25 03:00:00')));
    }

    /** La versión aritmética de networkdays da lo mismo que contar día por día (el recorrido original), con los feriados reales. */
    public function test_networkdays_aritmetico_igual_al_recorrido_dia_por_dia(): void
    {
        $c = $this->calendario();
        mt_srand(31227);

        for ($i = 0; $i < 1500; $i++) {
            $a = $this->d('2023-01-01')->addDays(mt_rand(0, 1200));
            $b = $a->addDays(mt_rand(-90, 800));
            [$desde, $hasta, $signo] = $b < $a ? [$b, $a, -1] : [$a, $b, 1];

            $esperado = 0;
            for ($d = $desde; $d <= $hasta; $d = $d->addDay()) {
                $esperado += $c->esHabil($d) ? 1 : 0;
            }

            $this->assertSame($signo * $esperado, $c->networkdays($a, $b), $a->toDateString().' → '.$b->toDateString());
        }
    }

    public function test_networkdays_con_feriado_en_fin_de_semana_no_resta(): void
    {
        $c = new CalendarioHabil(['2026-03-07', '2026-03-09']); // sábado y lunes

        $this->assertSame(4, $c->networkdays($this->d('2026-03-09'), $this->d('2026-03-13'))); // lunes feriado: 4 de 5
        $this->assertSame(5, $c->networkdays($this->d('2026-03-02'), $this->d('2026-03-08'))); // el sábado feriado no resta
    }

    public function test_networkdays_de_diez_mil_filas_con_plazos_de_anios_atras_es_rapido(): void
    {
        $c = $this->calendario();
        $a = $this->d('2024-01-02');
        $b = $this->d('2026-10-14');

        $t = microtime(true);
        for ($i = 0; $i < 10_000; $i++) {
            $c->networkdays($a, $b);
        }

        $this->assertLessThan(2.0, microtime(true) - $t, 'antes eran ~30 s: el PDF se quedaba sin tiempo');
    }
}
