<?php

namespace Tests\Feature\Db;

use App\Djibr\Core\CoreTicketFirmador;
use App\Models\Auditoria;
use App\Models\Entidad;
use App\Models\TicketUsado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\ConDatosDemo;
use Tests\Support\EntraPorCore;
use Tests\TestCase;

/** Entrada desde el CORE (PLAN §13.3): el ticket abre la sesión de DJIBR, se quita de la URL y no se puede reutilizar. */
class EntradaCoreTest extends TestCase
{
    use ConDatosDemo;
    use EntraPorCore;
    use RefreshDatabase;

    private const MENSAJE = 'No pudimos validar tu acceso. Vuelve a entrar desde Cumplio.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_ticket_valido_redirige_a_la_misma_ruta_sin_core_context_y_abre_sesion(): void
    {
        $respuesta = $this->get('/?core_context='.$this->ticketCore());

        $respuesta->assertStatus(302)->assertHeader('Location', '/');
        $this->assertStringNotContainsString('core_context', $respuesta->headers->get('Location'));
        $respuesta->assertHeader('Referrer-Policy', 'no-referrer');

        $this->conCookieDe($respuesta)->get('/')->assertOk()->assertSee('Municipalidad Demo de Prueba')->assertSee('panel-card', false);
    }

    public function test_la_cookie_es_djibr_session_http_only_y_host_only(): void
    {
        $cookie = $this->get('/?core_context='.$this->ticketCore())->getCookie('djibr_session', false);

        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertNull($cookie->getDomain(), 'sin Domain: solo el host de DJIBR, nunca .cumplio.pe');
        $this->assertSame('lax', $cookie->getSameSite());
    }

    public function test_conserva_el_resto_de_la_consulta(): void
    {
        $this->get('/data?anio=2025&core_context='.$this->ticketCore())->assertStatus(302)->assertHeader('Location', '/data?anio=2025');
        $this->get('/?mes=10&core_context='.$this->ticketCore())->assertHeader('Location', '/?mes=10');
    }

    public function test_crea_la_entidad_la_audita_y_registra_el_jti(): void
    {
        $this->get('/?core_context='.$this->ticketCore(['entidad_nombre' => 'Municipalidad de Santa Sofía Demo', 'titular' => 'Ana Titular'], entidad: 55))->assertStatus(302);

        $entidad = Entidad::find(55);
        $this->assertSame('Municipalidad de Santa Sofía Demo', $entidad->nombre);
        $this->assertSame('MSSD', $entidad->siglas);
        $this->assertSame('Ana Titular', $entidad->titular);
        $this->assertNotNull($entidad->ultimo_ingreso_at);

        $ingreso = Auditoria::where('accion', 'INGRESO')->sole();
        $this->assertSame([55, 7], [$ingreso->entidad_id, $ingreso->usuario_core_id]);
        $this->assertEquals(['sistema_id' => 3, 'perfil' => 'ESTANDAR_NIVEL_1', 'rol' => 'OPERADOR'], $ingreso->detalle);
        $this->assertStringNotContainsString('Ana Titular', json_encode($ingreso->toArray()));
        $this->assertSame(1, TicketUsado::where('entidad_id', 55)->count());
    }

    public function test_el_mismo_ticket_otra_vez_es_403_con_mensaje_generico_y_se_audita(): void
    {
        $ticket = $this->ticketCore();
        $this->get('/?core_context='.$ticket)->assertStatus(302);

        $segunda = $this->get('/?core_context='.$ticket)->assertForbidden()
            ->assertSee(self::MENSAJE)
            ->assertSee('data-testid="ir-a-cumplio"', false)
            ->assertHeader('Referrer-Policy', 'no-referrer');

        foreach (['reutilizado', 'jti', 'firma', 'exception'] as $detalle) {
            $this->assertStringNotContainsStringIgnoringCase($detalle, $segunda->getContent(), 'sin detalles técnicos');
        }

        $this->assertSame(['motivo' => 'reutilizado'], Auditoria::where('accion', 'ACCESO_DENEGADO')->sole()->detalle);
    }

    public function test_recargar_la_url_del_ticket_con_la_sesion_abierta_tambien_es_403(): void
    {
        $url = '/?core_context='.$this->ticketCore();
        $primera = $this->get($url);

        $this->conCookieDe($primera)->get($url)->assertForbidden()->assertSee(self::MENSAJE);
    }

    public function test_tickets_malos_son_403_y_se_auditan_sin_datos_personales(): void
    {
        $bueno = $this->ticketCore(['titular' => 'Ana Titular']);
        [$v, $cuerpo] = explode('.', $bueno);

        foreach ([
            'firma' => "{$v}.{$cuerpo}.".str_repeat('A', 43),
            'malformado' => 'basura',
            'vencido' => app(CoreTicketFirmador::class)->emitir((string) config('djibr.core.key'), 1, 7, 3, [], 120, time() - 1000),
        ] as $motivo => $ticket) {
            $this->get('/?core_context='.$ticket)->assertForbidden()->assertSee(self::MENSAJE);
            $this->assertTrue(Auditoria::where('accion', 'ACCESO_DENEGADO')->get()->contains(fn ($a) => $a->detalle === ['motivo' => $motivo]), $motivo);
        }

        $this->get('/?core_context[]=x')->assertForbidden(); // arreglo en vez de texto
        $this->assertStringNotContainsString('Ana Titular', json_encode(Auditoria::all()->toArray()));
        $this->assertSame(0, Entidad::count(), 'ningún ticket malo crea entidades');
    }

    public function test_un_ticket_malo_no_cierra_la_sesion_que_ya_estaba_abierta(): void
    {
        $abierta = $this->get('/?core_context='.$this->ticketCore());

        $this->conCookieDe($abierta)->get('/?core_context=basura')->assertForbidden();
        $this->conCookieDe($abierta)->get('/')->assertOk();
    }

    public function test_entrar_con_otro_ticket_reemplaza_la_sesion_y_no_arrastra_la_entidad_anterior(): void
    {
        $uno = $this->get('/?core_context='.$this->ticketCore(['entidad_nombre' => 'Entidad Uno'], entidad: 1));
        $dos = $this->conCookieDe($uno)->get('/?core_context='.$this->ticketCore(['entidad_nombre' => 'Entidad Dos'], entidad: 2, usuario: 9));

        $this->assertNotSame($uno->getCookie('djibr_session', false)->getValue(), $dos->getCookie('djibr_session', false)->getValue());
        $this->conCookieDe($dos)->get('/')->assertOk()->assertSee('Entidad Dos')->assertDontSee('Entidad Uno');
    }

    public function test_con_el_ctx_corto_que_hoy_manda_el_core_el_panel_funciona_con_valores_de_respaldo(): void
    {
        Storage::fake('local');
        $this->prepararDemo();

        $ticket = $this->ticketCore([
            'entidad_nombre' => 'Municipalidad Demo de Prueba', 'entidad_logo_url' => '', 'perfil_codigo' => 'ESTANDAR_NIVEL_1', 'rol_codigo' => 'OPERADOR',
            'permisos' => ['consultar' => true, 'reportar' => true, 'operar' => true, 'editar' => true, 'eliminar' => true, 'cargar_evidencia' => true, 'administrar' => false],
        ]);
        $entrada = $this->get('/?anio=2026&mes=10&core_context='.$ticket);

        $this->conCookieDe($entrada)->get('/?anio=2026&mes=10')->assertOk()
            ->assertSee('shell-user-name', false)->assertSee('>Usuario<', false) // sin usuario_nombre
            ->assertSee('2026 (228)')
            ->assertSee('data-testid="entidad-logo"', false);
    }

    public function test_sin_ticket_ni_sesion_es_401_con_boton_a_cumplio(): void
    {
        $this->get('/')->assertUnauthorized()
            ->assertSee('Ingresa desde Cumplio')
            ->assertSee('href="'.config('djibr.core.portal_url').'"', false)
            ->assertSee('data-testid="ir-a-cumplio"', false);
        $this->get('/data')->assertUnauthorized();
        $this->get('/reportes/2026/inicio-monitoreo.pdf')->assertUnauthorized();
    }

    public function test_sin_clave_en_el_servidor_el_ingreso_es_403(): void
    {
        config(['djibr.core.key' => '']);
        $ticket = $this->ticketCore();
        config(['djibr.core.key' => '']);

        $this->get('/?core_context='.$ticket)->assertForbidden();
        $this->assertSame(['motivo' => 'sin_clave'], Auditoria::where('accion', 'ACCESO_DENEGADO')->sole()->detalle);
    }

    public function test_la_sesion_se_cierra_a_las_8_horas_del_ingreso(): void
    {
        $entrada = $this->get('/?core_context='.$this->ticketCore());

        $this->conCookieDe($entrada)->get('/')->assertOk();

        session()->put('djibr.login_at', time() - 8 * 3600 - 60); // ingresó hace 8 h y 1 min
        session()->save();

        $this->conCookieDe($entrada)->get('/')->assertUnauthorized()->assertSee('Ingresa desde Cumplio');
    }

    public function test_la_sesion_guarda_el_ctx_como_arreglo_porque_la_serializacion_es_json(): void
    {
        $this->get('/?core_context='.$this->ticketCore(['titular' => 'Ana Titular']));

        $this->assertSame('json', config('session.serialization'));
        $guardado = session('djibr.ctx');
        $this->assertIsArray($guardado);
        $this->assertSame(1, $guardado['entidad_id']);
        $this->assertSame('Ana Titular', $guardado['ctx']['titular']);
        $this->assertSame($guardado, json_decode(json_encode($guardado), true), 'sobrevive a un viaje por JSON');
    }
}
