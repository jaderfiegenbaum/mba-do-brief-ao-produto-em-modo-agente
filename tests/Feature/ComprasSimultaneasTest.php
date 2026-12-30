<?php

namespace Tests\Feature;

use App\Models\Evento;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Usa processos separados e dados gravados de verdade. Com a transação única do
 * RefreshDatabase, as compras não disputariam a vaga e o teste passaria sempre.
 */
class ComprasSimultaneasTest extends TestCase
{
    use DatabaseMigrations;

    private const COMPRADORES = 30;

    private const RODADAS = 5;

    /** @var list<Process> */
    private array $processos = [];

    protected function tearDown(): void
    {
        foreach ($this->processos as $processo) {
            $processo->stop(0);
        }

        parent::tearDown();
    }

    #[TestWith(['direto'])]
    #[TestWith(['api'])]
    public function test_trinta_compras_simultaneas_vendem_so_os_cinco_lugares(string $canal): void
    {
        $entradas = [];

        for ($i = 0; $i < self::COMPRADORES; $i++) {
            $entradas[] = $entrada = new InputStream;
            $this->processos[] = $processo = new Process(
                [PHP_BINARY, 'tests/Concorrencia/comprador.php', $canal],
                base_path(),
                input: $entrada,
            );
            $processo->start();
        }

        $this->assertSame(['pronto' => self::COMPRADORES], $this->respostas(0));

        for ($rodada = 1; $rodada <= self::RODADAS; $rodada++) {
            $evento = Evento::factory()->publicado()->create(['lotacao' => 5]);

            foreach ($entradas as $entrada) {
                $entrada->write("{$evento->id}\n");
            }

            $this->assertEquals(['comprou' => 5, 'esgotado' => 25], $this->respostas($rodada), "Rodada {$rodada}");
            $this->assertSame(5, $evento->ingressos()->count(), "Rodada {$rodada}");
            $this->assertSame(0, $evento->vagasDisponiveis(), "Rodada {$rodada}");
        }
    }

    /** Espera a linha pedida de cada processo e conta quantas vezes cada resposta apareceu. */
    private function respostas(int $linha): array
    {
        $limite = microtime(true) + 30;

        do {
            $linhas = array_map(fn (Process $processo) => explode("\n", $processo->getOutput()), $this->processos);
            // A última parte ainda pode estar sendo escrita, por isso precisa existir uma depois dela.
            $faltam = array_filter($linhas, fn (array $saida) => ! isset($saida[$linha + 1]));

            if (! $faltam) {
                return array_count_values(array_column($linhas, $linha));
            }

            usleep(5000);
        } while (microtime(true) < $limite);

        $this->fail(count($faltam).' processos não responderam. '.implode("\n", array_map(
            fn (Process $processo) => $processo->getErrorOutput(),
            $this->processos,
        )));
    }
}
