<?php

namespace Tests\Unit;

use App\Djibr\Core\ContextoDemo;
use App\Djibr\Panel\EntidadVM;
use PHPUnit\Framework\TestCase;

class EntidadVMTest extends TestCase
{
    public function test_con_el_ctx_demo(): void
    {
        $e = EntidadVM::desdeCtx(ContextoDemo::ctx());

        $this->assertSame('Municipalidad Demo de Prueba', $e->nombre);
        $this->assertSame('Titular Demo (Alcalde)', $e->titular);
        $this->assertSame('Funcionario Demo (Gerente Municipal)', $e->funcionarioResponsable);
        $this->assertSame('Operador Demo', $e->operador);
    }

    public function test_lo_que_falta_sale_como_raya(): void
    {
        $e = EntidadVM::desdeCtx([]);

        $this->assertSame('—', $e->nombre);
        $this->assertSame('—', $e->titular);
        $this->assertSame('—', $e->funcionarioResponsable);
        $this->assertSame('—', $e->operador);
    }

    public function test_sin_cargo_solo_el_nombre_y_sin_nombre_raya(): void
    {
        $this->assertSame('Ana', EntidadVM::desdeCtx(['titular' => 'Ana'])->titular);
        $this->assertSame('—', EntidadVM::desdeCtx(['titular_cargo' => 'Alcalde'])->titular);
        $this->assertSame('—', EntidadVM::desdeCtx(['titular' => '  ', 'titular_cargo' => 'Alcalde'])->titular);
    }

    public function test_valores_que_no_son_texto_se_ignoran(): void
    {
        $this->assertSame('—', EntidadVM::desdeCtx(['entidad_nombre' => ['x']])->nombre);
    }

    public function test_el_logo_solo_se_acepta_si_es_ruta_local(): void
    {
        $generico = '/demo/logo-demo.svg';

        $this->assertSame('/logo', EntidadVM::desdeCtx(['entidad_logo_url' => '/logo'])->logoSrc());
        $this->assertSame($generico, EntidadVM::desdeCtx([])->logoSrc());
        $this->assertSame($generico, EntidadVM::desdeCtx(['entidad_logo_url' => 'https://otro.pe/x.png'])->logoSrc());
        $this->assertSame($generico, EntidadVM::desdeCtx(['entidad_logo_url' => '//otro.pe/x.png'])->logoSrc());
    }
}
