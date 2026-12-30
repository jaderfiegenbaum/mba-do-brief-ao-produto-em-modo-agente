<?php

namespace Tests\Feature;

use App\Enums\StatusIngresso;
use App\Models\Evento;
use App\Models\Ingresso;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Concorrencia\ProcessosSimultaneos;
use Tests\TestCase;

/**
 * Cancela o evento enquanto chegam compras e respostas do gateway. Usa processos
 * separados e dados gravados de verdade, como o teste de compras simultâneas.
 */
class CancelamentoSimultaneoTest extends TestCase
{
    use DatabaseMigrations, ProcessosSimultaneos;

    private const COMPRAS = 15;

    private const RESPOSTAS = 10;

    private const CANCELAMENTOS = 3;

    private const RODADAS = 8;

    public function test_nenhum_ingresso_continua_valendo_depois_do_cancelamento(): void
    {
        $this->iniciarProcessos(self::COMPRAS + self::RESPOSTAS + self::CANCELAMENTOS, 'operador.php');

        for ($rodada = 1; $rodada <= self::RODADAS; $rodada++) {
            $evento = Evento::factory()->publicado()->create(['lotacao' => 100]);
            $pendentes = Ingresso::factory()->count(self::RESPOSTAS)->for($evento)->create();

            // As compras e as respostas saem com 1 ms de diferença. O cancelamento sai no
            // meio delas, um pouco mais tarde a cada rodada.
            $this->enviar([
                ...array_map(fn (int $espera) => "comprar {$evento->id} {$espera}", range(1, self::COMPRAS)),
                ...$pendentes->map(fn (Ingresso $ingresso, int $espera) => "responder {$ingresso->id} {$espera}"),
                ...array_fill(0, self::CANCELAMENTOS, "cancelar {$evento->id} {$rodada}"),
            ]);
            $respostas = $this->respostas($rodada);
            $contexto = "Rodada {$rodada}: ".json_encode($respostas, JSON_UNESCAPED_UNICODE);

            $compras = $respostas['comprou'] ?? 0;
            $this->assertSame(self::COMPRAS, $compras + ($respostas['fora de venda'] ?? 0), $contexto);
            $this->assertSame(self::RESPOSTAS, $respostas['respondeu'] ?? 0, $contexto);
            $this->assertSame(1, $respostas['cancelou'] ?? 0, $contexto);
            $this->assertSame(self::CANCELAMENTOS - 1, $respostas['já cancelado'] ?? 0, $contexto);

            $status = $evento->ingressos()->toBase()->pluck('status')->countBy();
            $this->assertSame(Evento::CANCELADO, $evento->fresh()->situacao, $contexto);
            $this->assertSame(self::RESPOSTAS + $compras, $status->sum(), $contexto);
            $this->assertEmpty($status->except([
                StatusIngresso::Estornado->value,
                StatusIngresso::Cancelado->value,
            ]), "{$contexto} {$status}");
        }
    }
}
