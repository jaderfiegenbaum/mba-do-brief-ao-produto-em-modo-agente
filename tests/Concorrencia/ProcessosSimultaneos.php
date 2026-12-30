<?php

namespace Tests\Concorrencia;

use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

/**
 * Processos separados para os testes simultâneos, cada um com a própria conexão. O
 * roteiro escreve "pronto" ao iniciar e depois uma resposta para cada linha recebida.
 */
trait ProcessosSimultaneos
{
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

    private function iniciarProcessos(int $quantos, string $roteiro, string ...$argumentos): void
    {
        for ($i = 0; $i < $quantos; $i++) {
            $this->entradas[] = $entrada = new InputStream;
            $this->processos[] = $processo = new Process(
                [PHP_BINARY, "tests/Concorrencia/{$roteiro}", ...$argumentos],
                base_path(),
                input: $entrada,
            );
            $processo->start();
        }

        $this->assertSame(['pronto' => $quantos], $this->respostas(0));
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
