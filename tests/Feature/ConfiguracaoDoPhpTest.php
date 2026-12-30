<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConfiguracaoDoPhpTest extends TestCase
{
    /** Lê o php.ini, porque o Laravel e o PHPUnit mudam esses valores durante a execução. */
    public function test_erros_do_php_vao_para_o_log_e_nao_para_a_resposta(): void
    {
        $this->assertSame('0', get_cfg_var('display_errors'));
        $this->assertSame('0', get_cfg_var('display_startup_errors'));
        $this->assertSame('1', get_cfg_var('log_errors'));
    }
}
