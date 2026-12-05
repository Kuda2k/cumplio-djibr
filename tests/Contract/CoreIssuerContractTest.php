<?php

namespace Tests\Contract;

use App\Djibr\Core\Base64Url;
use App\Djibr\Core\CoreContextVerifier;
use App\Djibr\Core\CoreTicketFirmador;
use App\Djibr\Core\TicketInvalidoException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fixtures\Core\CoreContextIssuer;
use Tests\TestCase;

/**
 * Contrato con el CORE (PLAN §13.4): los tickets los emite una COPIA LITERAL de CoreContextIssuer.php del CORE
 * (tests/Fixtures/Core/) y DJIBR los verifica con CoreContextVerifier. Si el CORE cambia el formato (firma, claims, base64url,
 * lista blanca del ctx) y se vuelve a copiar el archivo, estas pruebas dicen qué se rompió.
 */
class CoreIssuerContractTest extends TestCase
{
    use RefreshDatabase;

    private function clave(): string
    {
        return (string) config('djibr.core.key');
    }

    /** El emisor del CORE con la configuración de config/core_context.php (la clave de DJIBR es la de las pruebas). */
    private function core(int $ttl = 120): CoreContextIssuer
    {
        return new CoreContextIssuer(['core_context' => [
            'issuer' => config('djibr.core.issuer'),
            'ttl_seconds' => $ttl,
            'systems' => ['djibr' => ['key' => $this->clave()], 'gia' => ['key' => $this->clave()]],
        ]]);
    }

    /**
     * El ctx que HOY manda la rama genérica del CORE a DJIBR (PortalEntidadController.php:5115-5131): entidad_logo_url va
     * vacío salvo en Integridad.
     *
     * @return array<string, mixed>
     */
    private function ctxActualDelCore(): array
    {
        return [
            'entidad_nombre' => 'Municipalidad Demo de Prueba',
            'entidad_logo_url' => '',
            'perfil_codigo' => 'ESTANDAR_NIVEL_1',
            'rol_codigo' => 'OPERADOR',
            'permisos' => [
                'consultar' => true, 'reportar' => true, 'operar' => true, 'editar' => true,
                'eliminar' => true, 'cargar_evidencia' => true, 'administrar' => false,
            ],
        ];
    }

    /**
     * El ctx de GIA (PortalEntidadController.php:5044-5084), que es el que se le pide a Jaime para DJIBR.
     *
     * @return array<string, mixed>
     */
    private function ctxDeGia(): array
    {
        return $this->ctxActualDelCore() + [
            'tipo_entidad' => 'MUNICIPALIDAD',
            'nivel_gobierno' => 'LOCAL',
            'titular' => 'Titular Demo',
            'titular_cargo' => 'Alcalde',
            'funcionario_responsable' => 'Funcionario Demo',
            'funcionario_responsable_cargo' => 'Gerente Municipal',
            'operador' => 'Operador Demo',
            'version_sistema' => '1.0.0',
            'perfil_nombre' => 'Estándar Nivel 1',
            'nivel_acceso_id' => 1,
            'nivel_acceso_nombre' => 'Edicion, consultas y reportes',
            'rol_nombre' => 'Operador',
            'modelo_operativo' => 'DJIBR_24_26',
            'modelo_operativo_nombre' => 'DJIBR 24-26 - M.Demo',
        ];
    }

    /** @return array<string, mixed> */
    private function decodificar(string $ticket): array
    {
        return json_decode((string) Base64Url::decodificar(explode('.', $ticket)[1]), true, 16, JSON_THROW_ON_ERROR);
    }

    public function test_un_ticket_del_core_con_el_ctx_de_hoy_se_verifica(): void
    {
        $ticket = $this->core()->issue('djibr', 42, 7, 3, $this->ctxActualDelCore());

        $contexto = app(CoreContextVerifier::class)->verify($ticket);

        $this->assertSame([7, 42, 3], [$contexto->usuarioId, $contexto->entidadId, $contexto->sistemaId]);
        $this->assertSame('Municipalidad Demo de Prueba', $contexto->ctx['entidad_nombre']);
        $this->assertSame('ESTANDAR_NIVEL_1', $contexto->ctx['perfil_codigo']);
        $this->assertTrue($contexto->ctx['permisos']['operar']);
        $this->assertFalse($contexto->ctx['permisos']['administrar']);
        $this->assertArrayNotHasKey('entidad_logo_url', $contexto->ctx, 'un logo vacío no se guarda');
    }

    public function test_un_ticket_del_core_con_el_ctx_de_gia_conserva_todos_sus_campos(): void
    {
        $ticket = $this->core()->issue('djibr', 42, 7, 3, $this->ctxDeGia());

        $ctx = app(CoreContextVerifier::class)->verify($ticket)->ctx;

        foreach (['titular', 'titular_cargo', 'funcionario_responsable', 'operador', 'perfil_nombre', 'nivel_acceso_nombre', 'rol_nombre', 'modelo_operativo_nombre'] as $clave) {
            $this->assertSame($this->ctxDeGia()[$clave], $ctx[$clave], $clave);
        }
        $this->assertSame(1, $ctx['nivel_acceso_id']);
    }

    public function test_el_core_de_hoy_descarta_usuario_nombre_entidad_siglas_y_anios_habilitados(): void
    {
        // Esta prueba documenta una brecha real (docs/NOTAS_CORE.md): la lista blanca de sanitizeContext() del CORE
        // (CoreContextIssuer.php:126-147) no incluye los tres campos nuevos. Cuando Jaime los agregue y se vuelva a
        // copiar el emisor, esta prueba fallará: es la señal para invertirla y quitar el aviso del README.
        $ticket = $this->core()->issue('djibr', 42, 7, 3, $this->ctxDeGia() + [
            'usuario_nombre' => 'Usuario Demo', 'entidad_siglas' => 'MDP', 'anios_habilitados' => [2024, 2025, 2026],
        ]);

        $ctx = $this->decodificar($ticket)['ctx'];

        foreach (['usuario_nombre', 'entidad_siglas', 'anios_habilitados'] as $clave) {
            $this->assertArrayNotHasKey($clave, $ctx, "el CORE ya deja pasar {$clave}: actualizar tests/Fixtures/Core y NOTAS_CORE.md");
        }
    }

    public function test_el_firmador_de_djibr_ticket_produce_byte_por_byte_lo_mismo_que_el_core(): void
    {
        $delCore = $this->core()->issue('djibr', 42, 7, 3, $this->ctxDeGia());
        $p = $this->decodificar($delCore);

        $nuestro = app(CoreTicketFirmador::class)->emitir($this->clave(), $p['entidad_id'], $p['sub'], $p['sistema_id'], $p['ctx'], $p['exp'] - $p['iat'], $p['iat'], $p['jti']);

        $this->assertSame($delCore, $nuestro);
    }

    public function test_formato_del_ticket_del_core(): void
    {
        $ticket = $this->core()->issue('djibr', 42, 7, 3, $this->ctxActualDelCore());
        [$version, $cuerpo, $firma] = explode('.', $ticket);

        $this->assertSame('v1', $version);
        $this->assertSame(['v', 'iss', 'aud', 'sub', 'entidad_id', 'sistema_id', 'iat', 'exp', 'jti', 'ctx'], array_keys($this->decodificar($ticket)));
        $this->assertDoesNotMatchRegularExpression('/[=+\/]/', $cuerpo.$firma, 'base64url sin relleno');
        $this->assertSame(32, strlen((string) Base64Url::decodificar($firma)), 'HMAC-SHA256 binario (32 bytes), no hexadecimal');
        $this->assertSame(
            Base64Url::codificar(hash_hmac('sha256', 'v1.'.$cuerpo, $this->clave(), true)),
            $firma,
        );
    }

    public function test_ttl_por_defecto_120_y_maximo_600(): void
    {
        $normal = $this->decodificar($this->core(120)->issue('djibr', 1, 1, 1, []));
        $this->assertSame(120, $normal['exp'] - $normal['iat']);

        $tope = $this->core(99999)->issue('djibr', 1, 1, 1, []);
        $this->assertSame(600, $this->decodificar($tope)['exp'] - $this->decodificar($tope)['iat']);
        app(CoreContextVerifier::class)->verify($tope); // el máximo del CORE es justo el máximo que DJIBR acepta
        $this->addToAssertionCount(1);
    }

    public function test_el_core_no_emite_sin_clave_y_djibr_lo_trata_como_ingreso_no_valido(): void
    {
        $sinClave = new CoreContextIssuer(['core_context' => ['systems' => ['djibr' => ['key' => '']]]]);

        $this->assertNull($sinClave->issue('djibr', 1, 1, 1, []), 'sin clave el CORE redirige sin ticket');
    }

    public function test_un_ticket_de_otro_sistema_no_sirve_en_djibr(): void
    {
        $deGia = $this->core()->issue('gia', 42, 7, 3, $this->ctxActualDelCore());

        $this->expectException(TicketInvalidoException::class);
        $this->expectExceptionMessage(TicketInvalidoException::AUDIENCIA);
        app(CoreContextVerifier::class)->verify($deGia);
    }

    public function test_el_ticket_de_administracion_central_de_integridad_no_sirve_en_djibr(): void
    {
        $admin = new CoreContextIssuer(['core_context' => ['issuer' => 'cumplio-core', 'systems' => ['integridad' => ['key' => str_repeat('k', 40)]]]]);
        $ticket = (string) $admin->issueIntegridadSuperadmin(1);

        $this->expectException(TicketInvalidoException::class);
        app(CoreContextVerifier::class)->verify($ticket);
    }
}
