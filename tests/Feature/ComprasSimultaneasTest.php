<?php

namespace Tests\Feature;

use App\Models\Evento;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concorrencia\ProcessosSimultaneos;
use Tests\TestCase;

/**
 * Usa processos separados e dados gravados de verdade. Com a transação única do
 * RefreshDatabase, as compras não disputariam a vaga e o teste passaria sempre.
 */
class ComprasSimultaneasTest extends TestCase
{
    use DatabaseMigrations, ProcessosSimultaneos;

    private const COMPRADORES = 30;

    private const RODADAS = 5;

    #[TestWith(['direto'])]
    #[TestWith(['api'])]
    public function test_trinta_compras_simultaneas_vendem_so_os_cinco_lugares(string $canal): void
    {
        $this->iniciarProcessos(self::COMPRADORES, 'comprador.php', $canal);

        for ($rodada = 1; $rodada <= self::RODADAS; $rodada++) {
            $evento = Evento::factory()->publicado()->create(['lotacao' => 5]);

            $this->enviar(array_fill(0, self::COMPRADORES, $evento->id));

            $this->assertEquals(['comprou' => 5, 'esgotado' => 25], $this->respostas($rodada), "Rodada {$rodada}");
            $this->assertSame(5, $evento->ingressos()->count(), "Rodada {$rodada}");
            $this->assertSame(0, $evento->vagasDisponiveis(), "Rodada {$rodada}");
        }
    }
}
