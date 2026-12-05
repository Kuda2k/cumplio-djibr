<?php

namespace Tests\Feature\Db;

use App\Djibr\Core\Base64Url;
use App\Djibr\Core\CoreContextVerifier;
use App\Models\Entidad;
use App\Models\TicketUsado;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\EntraPorCore;
use Tests\TestCase;

/** djibr:ticket, djibr:anios y djibr:purgar-tickets (PLAN §8.7, §8.8 y §5.6). */
class ComandosCoreTest extends TestCase
{
    use EntraPorCore;
    use RefreshDatabase;

    /** Ejecuta djibr:ticket y devuelve [código, salida]. */
    private function ticket(array $opciones = []): array
    {
        $codigo = Artisan::call('djibr:ticket', $opciones);

        return [$codigo, trim(Artisan::output())];
    }

    private function tokenDe(string $url): string
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $consulta);

        return $consulta['core_context'];
    }

    public function test_imprime_solo_la_url_con_un_ticket_que_djibr_acepta(): void
    {
        [$codigo, $salida] = $this->ticket(['--entidad' => 1]);

        $this->assertSame(0, $codigo);
        $this->assertStringStartsWith(rtrim((string) config('app.url'), '/').'/?core_context=v1.', $salida);
        $this->assertStringNotContainsString("\n", $salida, 'una sola línea: otros programas la leen tal cual');

        $contexto = app(CoreContextVerifier::class)->verify($this->tokenDe($salida));
        $this->assertSame(1, $contexto->entidadId);
        $this->assertSame('Usuario Demo', $contexto->ctx['usuario_nombre']);
        $this->assertTrue($contexto->ctx['permisos']['operar']);
    }

    public function test_abrir_la_url_entra_al_panel_y_recargarla_es_403(): void
    {
        $this->withoutVite();
        [, $url] = $this->ticket(['--entidad' => 1]);
        $ruta = '/?'.parse_url($url, PHP_URL_QUERY);

        $entrada = $this->get($ruta)->assertStatus(302)->assertHeader('Location', '/');
        $this->conCookieDe($entrada)->get('/')->assertOk()->assertSee('Municipalidad Demo de Prueba');

        $this->get($ruta)->assertForbidden();
    }

    public function test_cada_nivel_da_sus_permisos(): void
    {
        foreach (['NIVEL_1' => true, 'NIVEL_2' => false, 'NIVEL_3' => false] as $nivel => $opera) {
            $ctx = app(CoreContextVerifier::class)->verify($this->tokenDe($this->ticket(['--nivel' => $nivel])[1]))->ctx;

            $this->assertSame($opera, $ctx['permisos']['operar'], $nivel);
            $this->assertTrue($ctx['permisos']['consultar'], $nivel);
            $this->assertSame($nivel, $ctx['nivel_acceso_nombre']);
        }
    }

    public function test_formato_actual_es_el_ctx_corto_que_hoy_manda_el_core(): void
    {
        $ctx = app(CoreContextVerifier::class)->verify($this->tokenDe($this->ticket(['--ctx' => 'actual'])[1]))->ctx;

        $this->assertEqualsCanonicalizing(['entidad_nombre', 'perfil_codigo', 'rol_codigo', 'permisos'], array_keys($ctx));
    }

    public function test_sin_permisos_prueba_el_respaldo_por_nivel(): void
    {
        $ctx = app(CoreContextVerifier::class)->verify($this->tokenDe($this->ticket(['--sin-permisos' => true, '--nivel' => 'NIVEL_2'])[1]))->ctx;

        $this->assertArrayNotHasKey('permisos', $ctx);
        $this->assertSame('NIVEL_2', $ctx['nivel_acceso_nombre']);
    }

    public function test_ttl_se_limita_a_30_y_600(): void
    {
        foreach (['--ttl' => [5 => 30, 9999 => 600, 200 => 200]] as $opcion => $casos) {
            foreach ($casos as $pedido => $real) {
                $payload = json_decode((string) Base64Url::decodificar(explode('.', $this->tokenDe($this->ticket([$opcion => $pedido])[1]))[1]), true);

                $this->assertSame($real, $payload['exp'] - $payload['iat'], "ttl {$pedido}");
            }
        }
    }

    public function test_usa_los_datos_de_la_entidad_si_ya_existe(): void
    {
        Entidad::create(['id' => 5, 'nombre' => 'Municipalidad de Prueba Cinco', 'siglas' => 'MPC', 'titular' => 'Ana Titular', 'anios_habilitados' => [2025, 2026]]);

        $ctx = app(CoreContextVerifier::class)->verify($this->tokenDe($this->ticket(['--entidad' => 5, '--usuario' => 9])[1]))->ctx;

        $this->assertSame('Municipalidad de Prueba Cinco', $ctx['entidad_nombre']);
        $this->assertSame('MPC', $ctx['entidad_siglas']);
        $this->assertSame([2025, 2026], $ctx['anios_habilitados']);
    }

    public function test_se_niega_en_produccion(): void
    {
        $this->app['env'] = 'production';

        [$codigo, $salida] = $this->ticket();

        $this->assertSame(1, $codigo);
        $this->assertStringNotContainsString('core_context', $salida);
        $this->assertStringContainsString('no corre en producción', $salida);
    }

    public function test_funciona_en_local_testing_y_staging(): void
    {
        foreach (['local', 'testing', 'staging'] as $entorno) {
            $this->app['env'] = $entorno;
            $this->assertSame(0, $this->ticket()[0], $entorno);
        }
    }

    public function test_sin_clave_o_con_opciones_invalidas_falla_con_mensaje(): void
    {
        $this->assertSame(1, $this->ticket(['--nivel' => 'NIVEL_9'])[0]);
        $this->assertSame(1, $this->ticket(['--entidad' => 0])[0]);

        config(['djibr.core.key' => '']);
        [$codigo, $salida] = $this->ticket();
        $this->assertSame(1, $codigo);
        $this->assertStringContainsString('CORE_CONTEXT_KEY_DJIBR', $salida);
    }

    // ---- djibr:anios ----

    public function test_anios_fija_consulta_y_quita(): void
    {
        Entidad::create(['id' => 1, 'nombre' => 'Entidad Demo']);

        $this->artisan('djibr:anios', ['entidad' => 1, 'anios' => '2023-2026'])->expectsOutputToContain('2023, 2024, 2025, 2026')->assertSuccessful();
        $this->assertSame([2023, 2024, 2025, 2026], Entidad::find(1)->anios_habilitados);

        $this->artisan('djibr:anios', ['entidad' => 1, 'anios' => '2025, 2024'])->assertSuccessful();
        $this->assertSame([2024, 2025], Entidad::find(1)->anios_habilitados);

        $this->artisan('djibr:anios', ['entidad' => 1])->expectsOutputToContain('2024, 2025')->assertSuccessful();

        $this->artisan('djibr:anios', ['entidad' => 1, '--quitar' => true])->expectsOutputToContain('2024, 2025, 2026')->assertSuccessful(); // DJIBR_ANIOS_DEFECTO
        $this->assertNull(Entidad::find(1)->anios_habilitados);
    }

    public function test_anios_rechaza_formatos_y_entidades_que_no_existen(): void
    {
        Entidad::create(['id' => 1, 'nombre' => 'Entidad Demo', 'anios_habilitados' => [2026]]);

        foreach (['2026-2024', '2018-2020', '2020-2030', 'abc', '2024;2025', '20-26'] as $malo) {
            $this->artisan('djibr:anios', ['entidad' => 1, 'anios' => $malo])->assertFailed();
        }
        $this->assertSame([2026], Entidad::find(1)->anios_habilitados, 'no se tocó');

        $this->artisan('djibr:anios', ['entidad' => 99, 'anios' => '2024-2026'])->assertFailed();
    }

    // ---- djibr:purgar-tickets ----

    public function test_purgar_borra_solo_los_vencidos_hace_mas_de_un_dia(): void
    {
        $fila = fn (string $jti, string $exp) => ['jti' => $jti, 'entidad_id' => 1, 'usuario_core_id' => 1, 'exp' => $exp, 'usado_at' => now()];
        TicketUsado::insert([
            $fila('viejo', now()->subDays(2)->toDateTimeString()),
            $fila('de-ayer', now()->subHours(25)->toDateTimeString()),
            $fila('reciente', now()->subHours(23)->toDateTimeString()),
            $fila('vigente', now()->addMinutes(2)->toDateTimeString()),
        ]);

        $this->artisan('djibr:purgar-tickets')->expectsOutputToContain('Tickets purgados: 2')->assertSuccessful();

        $this->assertEqualsCanonicalizing(['reciente', 'vigente'], TicketUsado::pluck('jti')->all());
    }

    public function test_el_comando_esta_en_el_scheduler_a_diario(): void
    {
        $eventos = collect(app(Schedule::class)->events())->filter(fn ($e) => str_contains($e->command, 'djibr:purgar-tickets'));

        $this->assertCount(1, $eventos);
        $this->assertSame('0 0 * * *', $eventos->first()->expression);
    }
}
