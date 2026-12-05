<?php

namespace Tests\Feature;

use App\Http\Middleware\CoreContextEntry;
use App\Http\Middleware\DevFakeContext;
use App\Http\Middleware\EnsureCoreSession;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Session\Middleware\StartSession;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * DevFakeContext y DJIBR_DEV_NIVEL solo actúan con APP_ENV=local Y DJIBR_DEV_CTX=demo.
 * Fuera de eso, aunque el .env diga demo, no se inyecta ningún ctx y todo responde 401.
 */
class DevFakeContextEntornoTest extends TestCase
{
    /** @var array<string, array{mixed, mixed, string|false}> */
    private array $anteriores = [];

    protected function tearDown(): void
    {
        foreach ($this->anteriores as $clave => [$server, $env, $proceso]) {
            $server === null ? $this->quitar($_SERVER, $clave) : $_SERVER[$clave] = $server;
            $env === null ? $this->quitar($_ENV, $clave) : $_ENV[$clave] = $env;
            putenv($proceso === false ? $clave : "{$clave}={$proceso}");
        }

        parent::tearDown();
    }

    private function quitar(array &$variables, string $clave): void
    {
        unset($variables[$clave]);
    }

    /** Grupo `web` del kernel real (el del contrato; resolver la clase concreta crearía otro kernel). */
    private function grupoWeb(): array
    {
        return app(Kernel::class)->getMiddlewareGroups()['web'];
    }

    /** Arranca una aplicación nueva con esas variables de entorno, como si vinieran del .env. */
    private function conEntorno(array $variables): void
    {
        foreach ($variables as $clave => $valor) {
            $this->anteriores[$clave] ??= [$_SERVER[$clave] ?? null, $_ENV[$clave] ?? null, getenv($clave)];
            $_SERVER[$clave] = $_ENV[$clave] = $valor;
            putenv("{$clave}={$valor}");
        }

        $this->refreshApplication();
        $this->withoutVite();
    }

    /** @return array<string, array{string}> */
    public static function entornosNoLocales(): array
    {
        return ['production' => ['production'], 'staging' => ['staging'], 'testing' => ['testing']];
    }

    #[DataProvider('entornosNoLocales')]
    public function test_fuera_de_local_no_se_inyecta_ctx_aunque_el_env_diga_demo(string $entorno): void
    {
        $this->conEntorno(['APP_ENV' => $entorno, 'DJIBR_DEV_CTX' => 'demo', 'DJIBR_DEV_NIVEL' => 'NIVEL_3']);

        $this->assertSame($entorno, app()->environment());
        $this->assertSame('demo', config('djibr.dev_ctx'));
        $this->assertNotContains(DevFakeContext::class, $this->grupoWeb());
        $this->assertContains(EnsureCoreSession::class, $this->grupoWeb());

        foreach (['/', '/data', '/dashboard'] as $ruta) {
            $this->get($ruta)->assertUnauthorized()->assertSee('Ingresa desde Cumplio');
        }
        $this->assertNull(session('djibr.ctx'));
        $this->assertNull(session('djibr.login_at'));
    }

    public function test_el_ticket_se_procesa_antes_de_exigir_sesion_y_despues_de_la_sesion(): void
    {
        $this->conEntorno(['APP_ENV' => 'local', 'DJIBR_DEV_CTX' => 'demo']);

        $web = $this->grupoWeb();
        $orden = fn (string $clase) => array_search($clase, $web, true);

        $this->assertNotFalse($orden(CoreContextEntry::class));
        $this->assertLessThan($orden(EnsureCoreSession::class), $orden(CoreContextEntry::class), 'el ticket abre la sesión antes de que se la exija');
        $this->assertLessThan($orden(CoreContextEntry::class), $orden(StartSession::class), 'necesita la sesión iniciada');
        $this->assertLessThan($orden(CoreContextEntry::class), $orden(DevFakeContext::class));
    }

    public function test_en_produccion_el_ingreso_con_ticket_sigue_registrado_y_devfake_no(): void
    {
        $this->conEntorno(['APP_ENV' => 'production', 'DJIBR_DEV_CTX' => 'demo']);

        // Solo se mira el grupo de middleware: esta clase no usa transacciones y no debe escribir en la base.
        $this->assertNotContains(DevFakeContext::class, $this->grupoWeb());
        $this->assertContains(CoreContextEntry::class, $this->grupoWeb());
    }

    public function test_en_local_sin_dev_ctx_demo_tampoco(): void
    {
        foreach (['', 'otro'] as $valor) {
            $this->conEntorno(['APP_ENV' => 'local', 'DJIBR_DEV_CTX' => $valor, 'DJIBR_DEV_NIVEL' => 'NIVEL_1']);

            $this->assertNotContains(DevFakeContext::class, $this->grupoWeb());
            $this->get('/')->assertUnauthorized();
        }
    }

    public function test_en_local_con_demo_se_inyecta_el_ctx(): void
    {
        $this->conEntorno(['APP_ENV' => 'local', 'DJIBR_DEV_CTX' => 'demo', 'DJIBR_DEV_NIVEL' => 'NIVEL_1']);

        $this->assertContains(DevFakeContext::class, $this->grupoWeb());
        $this->get('/')->assertOk()->assertSee('Usuario Demo')->assertSee('Web | MDP');
        $this->assertIsInt(session('djibr.login_at'));

        $this->get('/data')->assertOk()->assertSee('btn-cargar-1', false);
    }

    public function test_en_local_con_demo_dev_nivel_cambia_los_permisos(): void
    {
        $this->conEntorno(['APP_ENV' => 'local', 'DJIBR_DEV_CTX' => 'demo', 'DJIBR_DEV_NIVEL' => 'NIVEL_3']);

        $html = $this->get('/data')->assertOk()->getContent();

        $this->assertStringNotContainsString('btn-cargar-', $html);
        $this->assertStringNotContainsString('modal-carga', $html);
    }

    public function test_dev_nivel_no_sirve_para_entrar_sin_dev_ctx(): void
    {
        $this->conEntorno(['APP_ENV' => 'local', 'DJIBR_DEV_CTX' => '', 'DJIBR_DEV_NIVEL' => 'NIVEL_1']);

        $this->get('/data')->assertUnauthorized();
    }

    public function test_salud_funciona_en_produccion_sin_ctx(): void
    {
        $this->conEntorno(['APP_ENV' => 'production', 'DJIBR_DEV_CTX' => 'demo']);

        $this->assertNotSame(401, $this->getJson('/salud')->getStatusCode());
    }
}
