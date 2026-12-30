<?php

namespace Tests\Feature;

use App\Enums\StatusIngresso;
use App\Models\Evento;
use App\Models\Ingresso;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Concorrencia\ProcessosSimultaneos;
use Tests\TestCase;

/** Usa processos separados e dados gravados de verdade, como o teste de compras simultâneas. */
class CheckinSimultaneoTest extends TestCase
{
    use DatabaseMigrations, ProcessosSimultaneos;

    private const ENVIOS = 20;

    private const RODADAS = 5;

    public function test_mesmo_codigo_enviado_ao_mesmo_tempo_libera_uma_entrada(): void
    {
        $this->iniciarProcessos(self::ENVIOS, 'operador.php');

        for ($rodada = 1; $rodada <= self::RODADAS; $rodada++) {
            $ingresso = Ingresso::factory()->confirmado()->create();

            $this->enviar(array_fill(0, self::ENVIOS, "conferir {$ingresso->id} 0"));

            $this->assertEquals(
                ['Entrada liberada' => 1, 'Ingresso já utilizado' => self::ENVIOS - 1],
                $this->respostas($rodada),
                "Rodada {$rodada}",
            );
            $this->assertNotNull($ingresso->fresh()->utilizado_em, "Rodada {$rodada}");
        }
    }

    public function test_cancelamento_no_meio_do_checkin_libera_antes_ou_recusa_depois(): void
    {
        $this->iniciarProcessos(self::ENVIOS + 1, 'operador.php');

        for ($rodada = 1; $rodada <= self::RODADAS; $rodada++) {
            $evento = Evento::factory()->publicado()->create(['lotacao' => 100]);
            $ingressos = Ingresso::factory()->count(self::ENVIOS)->for($evento)->confirmado()->create();

            // Os check-ins saem com 1 ms de diferença, e o cancelamento sai no meio deles.
            $this->enviar([
                ...$ingressos->map(fn (Ingresso $ingresso, int $espera) => "conferir {$ingresso->id} {$espera}"),
                "cancelar {$evento->id} ".$rodada * 2,
            ]);
            $respostas = $this->respostas($rodada);
            $contexto = "Rodada {$rodada}: ".json_encode($respostas, JSON_UNESCAPED_UNICODE);

            $liberadas = $respostas['Entrada liberada'] ?? 0;
            $this->assertSame(1, $respostas['cancelou'] ?? 0, $contexto);
            $this->assertSame(self::ENVIOS, $liberadas + ($respostas['Evento cancelado'] ?? 0), $contexto);
            $this->assertSame($liberadas, $evento->ingressos()->whereNotNull('utilizado_em')->count(), $contexto);
            $this->assertSame(
                self::ENVIOS,
                $evento->ingressos()->where('status', StatusIngresso::Estornado)->count(),
                $contexto,
            );
        }
    }
}
