<?php

namespace Tests\Feature;

use App\Enums\StatusIngresso;
use App\Models\Evento;
use App\Models\Ingresso;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Cancela o evento enquanto chegam compras e respostas do gateway. Usa processos
 * separados e dados gravados de verdade, como o teste de compras simultâneas.
 */
class CancelamentoSimultaneoTest extends TestCase
{
    use DatabaseMigrations;

    private const COMPRAS = 15;

    private const RESPOSTAS = 10;

    private const CANCELAMENTOS = 3;

    private const RODADAS = 8;

    /** @var list<Process> */
    private array $processos = [];

    /** @var list<InputStream> */
    private array $entradas = [];

    protected function tearDown(): void
    {
        foreach ($this->processos as $processo) {
            $processo->stop(0);
        }

        parent::tearDown();
    }

    public function test_nenhum_ingresso_continua_valendo_depois_do_cancelamento(): void
    {
        for ($i = 0; $i < self::COMPRAS + self::RESPOSTAS + self::CANCELAMENTOS; $i++) {
            $this->entradas[] = $entrada = new InputStream;
            $this->processos[] = $processo = new Process(
                [PHP_BINARY, 'tests/Concorrencia/operador.php'],
                base_path(),
                input: $entrada,
            );
            $processo->start();
        }

        $this->respostas(0);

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

    /** @param  list<string>  $linhas  uma para cada processo */
    private function enviar(array $linhas): void
    {
        foreach ($linhas as $i => $linha) {
            $this->entradas[$i]->write("{$linha}\n");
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
