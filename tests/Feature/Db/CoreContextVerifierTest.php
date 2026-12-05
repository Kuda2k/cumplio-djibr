<?php

namespace Tests\Feature\Db;

use App\Djibr\Core\Base64Url;
use App\Djibr\Core\CoreContextVerifier;
use App\Djibr\Core\TicketInvalidoException;
use App\Djibr\Core\TicketReutilizadoException;
use App\Models\TicketUsado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Casos de PLAN §13.1 para CoreContextVerifier: cada ticket malo lanza su motivo y no deja rastro en djibr_tickets_usados. */
class CoreContextVerifierTest extends TestCase
{
    use RefreshDatabase;

    private function clave(): string
    {
        return (string) config('djibr.core.key');
    }

    /** @return array<string, mixed> un payload válido, como el del CORE */
    private function payload(array $cambios = []): array
    {
        $ahora = time();

        return array_replace([
            'v' => 1, 'iss' => 'cumplio-core', 'aud' => 'djibr', 'sub' => 7, 'entidad_id' => 42, 'sistema_id' => 3,
            'iat' => $ahora, 'exp' => $ahora + 120, 'jti' => bin2hex(random_bytes(16)), 'ctx' => ['entidad_nombre' => 'Entidad Demo'],
        ], $cambios);
    }

    /** Firma como el CORE: HMAC binario sobre «v1.<payload>» y base64url sin relleno. */
    private function firmar(array $payload, ?string $clave = null, bool $binario = true): string
    {
        $cuerpo = Base64Url::codificar(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return "v1.{$cuerpo}.".Base64Url::codificar(hash_hmac('sha256', "v1.{$cuerpo}", $clave ?? $this->clave(), $binario));
    }

    private function verificar(string $ticket)
    {
        return app(CoreContextVerifier::class)->verify($ticket);
    }

    public function test_ticket_valido(): void
    {
        $p = $this->payload();
        $c = $this->verificar($this->firmar($p));

        $this->assertSame([7, 42, 3, $p['exp'], $p['jti']], [$c->usuarioId, $c->entidadId, $c->sistemaId, $c->exp, $c->jti]);
        $this->assertSame('Entidad Demo', $c->ctx['entidad_nombre']);
        $this->assertSame(1, TicketUsado::where('jti', $p['jti'])->count());
    }

    /** @return array<string, array{callable(self): string, string}> */
    public static function tickets_malos(): array
    {
        return [
            'firma de otra clave' => [fn (self $t) => $t->firmar($t->payload(), 'otra-clave-que-no-es-la-de-djibr-0123456789'), TicketInvalidoException::FIRMA],
            'firma hexadecimal (el CORE firma binario)' => [fn (self $t) => $t->firmar($t->payload(), null, false), TicketInvalidoException::FIRMA],
            'payload alterado' => [function (self $t) {
                [$v, , $firma] = explode('.', $t->firmar($t->payload()));

                return "{$v}.".Base64Url::codificar(json_encode($t->payload(['entidad_id' => 99]))).".{$firma}";
            }, TicketInvalidoException::FIRMA],
            'audiencia distinta' => [fn (self $t) => $t->firmar($t->payload(['aud' => 'gia'])), TicketInvalidoException::AUDIENCIA],
            'emisor distinto' => [fn (self $t) => $t->firmar($t->payload(['iss' => 'otro-core'])), TicketInvalidoException::EMISOR],
            'versión distinta' => [fn (self $t) => $t->firmar($t->payload(['v' => 2])), TicketInvalidoException::VERSION],
            'vencido' => [fn (self $t) => $t->firmar($t->payload(['iat' => time() - 400, 'exp' => time() - 100])), TicketInvalidoException::VENCIDO],
            'TTL de más de 600 s' => [fn (self $t) => $t->firmar($t->payload(['exp' => time() + 601])), TicketInvalidoException::TTL],
            'emitido en el futuro' => [fn (self $t) => $t->firmar($t->payload(['iat' => time() + 120, 'exp' => time() + 240])), TicketInvalidoException::TTL],
            'sub no entero' => [fn (self $t) => $t->firmar($t->payload(['sub' => '7'])), TicketInvalidoException::CLAIMS],
            'entidad_id cero' => [fn (self $t) => $t->firmar($t->payload(['entidad_id' => 0])), TicketInvalidoException::CLAIMS],
            'sin jti' => [fn (self $t) => $t->firmar(array_diff_key($t->payload(), ['jti' => 1])), TicketInvalidoException::CLAIMS],
            'jti de más de 64 caracteres' => [fn (self $t) => $t->firmar($t->payload(['jti' => str_repeat('a', 65)])), TicketInvalidoException::CLAIMS],
            'ctx que no es objeto' => [fn (self $t) => $t->firmar($t->payload(['ctx' => 'texto'])), TicketInvalidoException::CLAIMS],
            'vacío' => [fn () => '', TicketInvalidoException::MALFORMADO],
            'sin firma' => [fn () => 'v1.abc', TicketInvalidoException::MALFORMADO],
            'cuatro partes' => [fn () => 'v1.a.b.c', TicketInvalidoException::MALFORMADO],
            'otra versión en el prefijo' => [fn (self $t) => 'v2'.substr($t->firmar($t->payload()), 2), TicketInvalidoException::MALFORMADO],
            'payload que no es JSON' => [function (self $t) {
                $cuerpo = Base64Url::codificar('esto no es json');

                return "v1.{$cuerpo}.".Base64Url::codificar(hash_hmac('sha256', "v1.{$cuerpo}", $t->clave(), true));
            }, TicketInvalidoException::MALFORMADO],
            'payload JSON que no es objeto' => [function (self $t) {
                $cuerpo = Base64Url::codificar('[1,2,3]');

                return "v1.{$cuerpo}.".Base64Url::codificar(hash_hmac('sha256', "v1.{$cuerpo}", $t->clave(), true));
            }, TicketInvalidoException::MALFORMADO],
            'más de 8 KB' => [fn (self $t) => $t->firmar($t->payload(['ctx' => ['entidad_nombre' => str_repeat('x', 9000)]])), TicketInvalidoException::TAMANO],
        ];
    }

    #[DataProvider('tickets_malos')]
    public function test_un_ticket_malo_se_rechaza_con_su_motivo_y_no_se_marca_usado(callable $armar, string $motivo): void
    {
        try {
            $this->verificar($armar($this));
            $this->fail('Debió rechazarse: '.$motivo);
        } catch (TicketInvalidoException $e) {
            $this->assertSame($motivo, $e->motivo);
        }

        $this->assertSame(0, TicketUsado::count(), 'un ticket rechazado no consume jti');
    }

    public function test_reutilizado(): void
    {
        $ticket = $this->firmar($this->payload());
        $this->verificar($ticket);

        $this->expectException(TicketReutilizadoException::class);
        $this->verificar($ticket);
    }

    public function test_el_reuso_no_aborta_la_transaccion_de_la_base(): void
    {
        $ticket = $this->firmar($this->payload());
        $this->verificar($ticket);

        try {
            $this->verificar($ticket);
        } catch (TicketReutilizadoException) {
        }

        $this->assertSame(1, TicketUsado::count(), 'la base sigue respondiendo tras el duplicado');
    }

    public function test_sin_clave_configurada_no_se_acepta_nada(): void
    {
        $ticket = $this->firmar($this->payload());
        config(['djibr.core.key' => '']);

        $this->expectException(TicketInvalidoException::class);
        $this->expectExceptionMessage(TicketInvalidoException::SIN_CLAVE);
        $this->verificar($ticket);
    }

    public function test_holgura_de_30_segundos(): void
    {
        $this->verificar($this->firmar($this->payload(['iat' => time() - 140, 'exp' => time() - 20]))); // venció hace 20 s: dentro de la holgura
        $this->verificar($this->firmar($this->payload(['iat' => time() + 20, 'exp' => time() + 140]))); // emitido 20 s "en el futuro"
        $this->assertSame(2, TicketUsado::count());

        $this->expectException(TicketInvalidoException::class);
        $this->verificar($this->firmar($this->payload(['iat' => time() - 160, 'exp' => time() - 40])));
    }

    public function test_ttl_de_exactamente_600_es_valido(): void
    {
        $this->verificar($this->firmar($this->payload(['exp' => time() + 600])));
        $this->assertSame(1, TicketUsado::count());
    }

    public function test_el_ctx_se_sanea(): void
    {
        $largo = str_repeat('á', 300);
        $ctx = $this->verificar($this->firmar($this->payload(['ctx' => [
            'entidad_nombre' => $largo,
            'titular' => "  Ana\x00 Pérez  ",
            'operador' => ['no', 'es', 'texto'],
            'campo_desconocido' => 'x',
            'password' => 'secreto',
            'nivel_acceso_id' => '2',
            'modelo_operativo' => null,
            'permisos' => ['consultar' => 1, 'puede_operar' => 'true', 'editar' => 0, 'eliminar' => 'no', 'hackear' => true, 'administrar' => false],
            'anios_habilitados' => [2024, '2025', 1999, 'x', 2026],
            'usuario_nombre' => 'Usuario Demo',
            'entidad_siglas' => 'MDP',
        ]])))->ctx;

        $this->assertSame(255, mb_strlen($ctx['entidad_nombre']));
        $this->assertSame('Ana  Pérez', $ctx['titular']);
        $this->assertSame(2, $ctx['nivel_acceso_id']);
        $this->assertSame(['consultar' => true, 'puede_operar' => true, 'editar' => false, 'eliminar' => false, 'administrar' => false], $ctx['permisos']);
        $this->assertSame([2024, 2025, 2026], $ctx['anios_habilitados']);
        $this->assertSame('Usuario Demo', $ctx['usuario_nombre']);
        $this->assertSame('MDP', $ctx['entidad_siglas']);
        foreach (['operador', 'campo_desconocido', 'password', 'modelo_operativo'] as $fuera) {
            $this->assertArrayNotHasKey($fuera, $ctx);
        }
    }

    public function test_base64url_acepta_solo_su_alfabeto(): void
    {
        $this->assertSame('hola?>', Base64Url::decodificar(Base64Url::codificar('hola?>')));
        $this->assertNull(Base64Url::decodificar('aG9sYQ==')); // con relleno
        $this->assertNull(Base64Url::decodificar('aG9s+A')); // alfabeto estándar
        $this->assertNull(Base64Url::decodificar('a'));
        $this->assertNull(Base64Url::decodificar(''));
    }
}
