<?php

namespace Tests\Feature\Db;

use App\Djibr\Calc\Estado;
use App\Djibr\Calc\Oportunidad;
use App\Djibr\Core\CurrentEntidad;
use App\Models\Auditoria;
use App\Models\Carga;
use App\Models\Entidad;
use App\Models\Feriado;
use App\Models\Registro;
use App\Models\TicketUsado;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreaDatos;
use Tests\TestCase;

class ModelosTest extends TestCase
{
    use CreaDatos;
    use RefreshDatabase;

    public function test_la_entidad_conserva_el_id_del_core(): void
    {
        Entidad::create(['id' => 487, 'nombre' => 'Entidad Demo', 'anios_habilitados' => [2024, 2025, 2026]]);

        $entidad = Entidad::find(487);

        $this->assertFalse($entidad->incrementing);
        $this->assertSame(487, $entidad->id);
        $this->assertSame([2024, 2025, 2026], $entidad->anios_habilitados);
        $this->assertInstanceOf(CarbonImmutable::class, $entidad->created_at);
    }

    public function test_la_carga_tiene_fechas_inmutables_y_resumen_como_array(): void
    {
        $this->entidad(1);
        $carga = $this->carga(1, 2026, 10, [
            'fecha_emision' => '2026-10-15 00:38:15',
            'resumen' => ['oportunidades' => ['INICIO' => 93], 'advertencias' => []],
        ]);

        $leida = CurrentEntidad::usar(1, fn () => Carga::find($carga->id));

        $this->assertInstanceOf(CarbonImmutable::class, $leida->fecha_corte);
        $this->assertSame('2026-10-14 03:00:00', $leida->fecha_corte->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-15 00:38:15', $leida->fecha_emision->format('Y-m-d H:i:s'));
        $this->assertInstanceOf(CarbonImmutable::class, $leida->created_at);
        $this->assertSame(93, $leida->resumen['oportunidades']['INICIO']);
        $this->assertSame(2026, $leida->anio);
        $this->assertSame(10, $leida->mes);
    }

    public function test_el_registro_tiene_enums_fechas_y_jsonb(): void
    {
        $this->entidad(1);
        $carga = $this->carga(1);
        $this->registro($carga, [
            'oportunidad' => 'CESE', 'oportunidad_raw' => 'AL CESAR',
            'estado' => 'PRESENTACION_TARDIA', 'estado_raw' => 'PRESENTACION TARDIA',
            'fecha_inicio' => '2023-07-27', 'fecha_cese' => '2026-01-16', 'fecha_presentacion' => '2026-02-20',
            'fila_original' => ['NUMERAL' => '1', 'N° DOCUMENTO' => sprintf('%08d', 12345), 'FECHA CESE DEL CARGO' => '16/01/2026'],
        ]);

        $r = CurrentEntidad::usar(1, fn () => Registro::first());

        $this->assertSame(Oportunidad::CESE, $r->oportunidad);
        $this->assertSame(Estado::PRESENTACION_TARDIA, $r->estado);
        $this->assertInstanceOf(CarbonImmutable::class, $r->fecha_inicio);
        $this->assertSame('2026-01-16', $r->fecha_cese->toDateString());
        $this->assertNull($r->fecha_observacion);
        $this->assertSame(sprintf('%08d', 12345), $r->fila_original['N° DOCUMENTO']);
        $this->assertArrayNotHasKey('updated_at', $r->getAttributes());
        $this->assertNotNull($r->created_at);
    }

    public function test_registro_sin_updated_at(): void
    {
        $this->assertNull(Registro::UPDATED_AT);
        $this->assertNull(Auditoria::UPDATED_AT);
        $this->assertSame('created_at', Registro::CREATED_AT);
    }

    public function test_feriado_fecha_inmutable_y_global(): void
    {
        $this->feriado(null, '2026-05-01');

        $f = Feriado::withoutGlobalScopes()->first();

        $this->assertInstanceOf(CarbonImmutable::class, $f->fecha);
        $this->assertSame('2026-05-01', $f->fecha->toDateString());
        $this->assertTrue($f->esGlobal());
    }

    public function test_auditoria_con_entidad_y_usuario_nulos(): void
    {
        $a = Auditoria::create([
            'accion' => 'ACCESO_DENEGADO',
            'detalle' => ['motivo' => 'firma_invalida'],
            'ip' => '190.223.10.5',
            'user_agent' => 'Mozilla/5.0',
        ]);

        $leida = Auditoria::find($a->id);

        $this->assertNull($leida->entidad_id);
        $this->assertNull($leida->usuario_core_id);
        $this->assertSame(['motivo' => 'firma_invalida'], $leida->detalle);
        $this->assertSame('190.223.10.5', $leida->ip);
        $this->assertInstanceOf(CarbonImmutable::class, $leida->created_at);
    }

    public function test_auditoria_acepta_ipv6(): void
    {
        $a = Auditoria::create(['accion' => 'INGRESO', 'entidad_id' => 1, 'usuario_core_id' => 5, 'detalle' => [], 'ip' => '2800:200::1']);

        $this->assertSame('2800:200::1', Auditoria::find($a->id)->ip);
    }

    public function test_ticket_usado_con_pk_jti(): void
    {
        $t = TicketUsado::create(['jti' => 'a1b2-c3', 'entidad_id' => 1, 'usuario_core_id' => 5, 'exp' => now()->addMinutes(2), 'usado_at' => now()]);

        $this->assertFalse($t->incrementing);
        $this->assertSame('string', $t->getKeyType());
        $this->assertFalse($t->usesTimestamps());
        $this->assertSame('a1b2-c3', TicketUsado::find('a1b2-c3')->getKey());
        $this->assertInstanceOf(CarbonImmutable::class, TicketUsado::find('a1b2-c3')->exp);
    }

    public function test_eliminar_la_carga_con_eloquent_borra_sus_registros(): void
    {
        $this->entidad(1);
        $carga = $this->carga(1);
        $this->registro($carga, ['numeral' => 1]);
        $this->registro($carga, ['numeral' => 2, 'dni' => '90000074']);

        CurrentEntidad::usar(1, fn () => Carga::find($carga->id)->delete());

        $this->assertSame(0, DB::table('djibr_registros')->count());
        $this->assertSame(0, DB::table('djibr_cargas')->count());
    }

    public function test_fechas_de_eloquent_son_inmutables_en_toda_la_app(): void
    {
        $this->assertInstanceOf(CarbonImmutable::class, now());
    }

    public function test_hora_de_lima_de_ida_y_vuelta(): void
    {
        $this->assertSame('America/Lima', config('app.timezone'));

        $t = TicketUsado::create(['jti' => 'tz', 'entidad_id' => 1, 'usuario_core_id' => 1, 'exp' => '2026-10-29 10:00:00', 'usado_at' => '2026-10-29 09:58:00']);
        $leido = TicketUsado::find($t->jti);

        $this->assertSame('2026-10-29 10:00:00', $leido->exp->format('Y-m-d H:i:s'));
        $this->assertSame('2026-10-29 15:00:00', $leido->exp->utc()->format('Y-m-d H:i:s')); // Lima = UTC−5
    }
}
