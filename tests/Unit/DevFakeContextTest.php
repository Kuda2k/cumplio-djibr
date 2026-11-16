<?php

namespace Tests\Unit;

use App\Http\Middleware\DevFakeContext;
use PHPUnit\Framework\TestCase;

class DevFakeContextTest extends TestCase
{
    public function test_solo_se_habilita_en_local_con_dev_ctx_demo(): void
    {
        $this->assertTrue(DevFakeContext::habilitado('local', 'demo'));

        $this->assertFalse(DevFakeContext::habilitado('local', ''));
        $this->assertFalse(DevFakeContext::habilitado('local', null));
        $this->assertFalse(DevFakeContext::habilitado('local', 'otro'));
        $this->assertFalse(DevFakeContext::habilitado('production', 'demo'));
        $this->assertFalse(DevFakeContext::habilitado('staging', 'demo'));
        $this->assertFalse(DevFakeContext::habilitado('testing', 'demo'));
        $this->assertFalse(DevFakeContext::habilitado(null, 'demo'));
    }
}
