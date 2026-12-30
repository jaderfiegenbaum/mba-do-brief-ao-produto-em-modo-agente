<?php

namespace Tests\Feature;

use App\Actions\CancelarEvento;
use App\Actions\ComprarIngresso;
use App\Enums\StatusIngresso;
use App\Models\Evento;
use App\Models\Ingresso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class CancelamentoTest extends TestCase
{
    use RefreshDatabase;

    private User $organizador;

    private Evento $evento;

    private string $gestao;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2030-05-10 12:00:00');
        $this->organizador = User::factory()->organizador()->create();
        $this->evento = Evento::factory()->for($this->organizador, 'organizador')->publicado()->create()->fresh();
        $this->gestao = "/organizador/eventos/{$this->evento->id}";
    }

    private function cancelar(): void
    {
        $this->actingAs($this->organizador)->post("{$this->gestao}/cancelar")
            ->assertRedirect($this->gestao)
            ->assertSessionHasNoErrors();
    }

    public function test_organizador_cancela_evento_publicado(): void
    {
        $this->actingAs($this->organizador)->get($this->gestao)
            ->assertSee(['O cancelamento não tem volta', 'type="checkbox" required'], false)
            ->assertDontSee('Evento cancelado');

        $this->cancelar();

        $this->assertSame(Evento::CANCELADO, $this->evento->fresh()->situacao);
        $this->get($this->gestao)->assertOk()
            ->assertSee(['O evento foi cancelado', 'Evento cancelado'])
            ->assertDontSee(['Salvar', 'Publicar', 'Cancelar evento']);
        $this->get('/organizador')->assertSee([$this->evento->nome, '(cancelado)']);
    }

    public function test_rascunho_nao_pode_ser_cancelado(): void
    {
        $rascunho = Evento::factory()->for($this->organizador, 'organizador')->create()->fresh();
        $gestao = "/organizador/eventos/{$rascunho->id}";

        $this->actingAs($this->organizador)->get($gestao)->assertDontSee('Cancelar evento');
        $this->followingRedirects()->post("{$gestao}/cancelar")
            ->assertOk()
            ->assertSee('Só um evento publicado pode ser cancelado.');

        $this->assertEquals($rascunho->getAttributes(), $rascunho->fresh()->getAttributes());
    }

    public function test_cancelamento_nao_tem_volta(): void
    {
        $ingresso = Ingresso::factory()->for($this->evento)->confirmado()->create();
        $this->cancelar();
        $evento = $this->evento->fresh()->getAttributes();
        $estornado = $ingresso->fresh()->getAttributes();
        $this->travel(1)->minutes();

        $this->put($this->gestao, [
            'nome' => 'Outro', 'inicio' => '2030-06-10T20:30', 'local' => 'Bar', 'lotacao' => '50', 'preco' => '1,00',
        ])->assertRedirect($this->gestao)->assertSessionHasErrors('evento');
        $this->post("{$this->gestao}/publicar")->assertRedirect($this->gestao)->assertSessionHasErrors('evento');
        $this->post("{$this->gestao}/cancelar")->assertRedirect($this->gestao)
            ->assertSessionHas('aviso', 'Este evento já estava cancelado.');

        $this->assertEquals($evento, $this->evento->fresh()->getAttributes());
        $this->assertEquals($estornado, $ingresso->fresh()->getAttributes());
    }

    public function test_evento_cancelado_sai_da_venda(): void
    {
        $pagina = "/eventos/{$this->evento->id}";
        $this->get('/')->assertSee($this->evento->nome);
        $this->get($pagina)->assertOk();

        $this->cancelar();

        $this->actingAs(User::factory()->create());
        $this->get('/')->assertOk()->assertDontSee($this->evento->nome);
        $this->get($pagina)->assertNotFound();
        $this->post("{$pagina}/comprar", ['cartao' => '4000000000000001'])->assertNotFound();
        $this->assertDatabaseCount('ingressos', 0);
        $this->assertDatabaseCount('jobs', 0);
    }

    #[DataProvider('mudancas')]
    public function test_muda_o_status_dos_ingressos(StatusIngresso $antes, StatusIngresso $depois): void
    {
        $ingresso = Ingresso::factory()->for($this->evento)->status($antes)->create();

        $this->cancelar();

        $this->assertSame($depois, $ingresso->fresh()->status);
        $this->assertSame(0, $this->evento->fresh()->vagasDisponiveis());
        $this->assertSame(0, $this->evento->fresh()->vagasOcupadas());
        $this->actingAs($ingresso->comprador)->get('/meus-ingressos')->assertSee([$depois->rotulo(), $ingresso->codigo]);
    }

    public static function mudancas(): array
    {
        return [
            'confirmado' => [StatusIngresso::Confirmado, StatusIngresso::Estornado],
            'pendente' => [StatusIngresso::Pendente, StatusIngresso::Cancelado],
            'recusado' => [StatusIngresso::Recusado, StatusIngresso::Recusado],
        ];
    }

    #[DataProvider('cartoes')]
    public function test_resposta_do_gateway_depois_do_cancelamento_nao_muda_nada(string $cartao): void
    {
        $ingresso = app(ComprarIngresso::class)->executar($this->evento->id, $cartao, 'ana@example.com');
        $this->cancelar();

        $this->travel(40)->seconds();
        $this->artisan('queue:work', ['--stop-when-empty' => true]);

        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertSame(StatusIngresso::Cancelado, $ingresso->fresh()->status);
    }

    public static function cartoes(): array
    {
        return [
            'aprovado' => ['4000000000000001'],
            'recusado' => ['4000000000000002'],
            'aprovado lento' => ['4000000000000003'],
            'recusado lento' => ['4000000000000004'],
        ];
    }

    public function test_mantem_o_registro_da_entrada(): void
    {
        $ingresso = Ingresso::factory()->for($this->evento)->confirmado()->create();
        $ingresso->utilizado_em = '2030-05-10 11:30:00';
        $ingresso->save();

        $this->cancelar();

        $this->assertSame(StatusIngresso::Estornado, $ingresso->fresh()->status);
        $this->assertSame('2030-05-10 11:30:00', $ingresso->fresh()->utilizado_em->toDateTimeString());
    }

    public function test_nao_mexe_em_outros_eventos(): void
    {
        $outro = Evento::factory()->for($this->organizador, 'organizador')->publicado()->create()->fresh();
        $ingressos = collect([StatusIngresso::Confirmado, StatusIngresso::Pendente])
            ->map(fn ($status) => Ingresso::factory()->for($outro)->status($status)->create()->fresh());

        $this->cancelar();

        $this->assertEquals($outro->getAttributes(), $outro->fresh()->getAttributes());
        foreach ($ingressos as $ingresso) {
            $this->assertEquals($ingresso->getAttributes(), $ingresso->fresh()->getAttributes());
        }
    }

    public function test_so_o_dono_cancela(): void
    {
        $ingresso = Ingresso::factory()->for($this->evento)->confirmado()->create();
        $url = "{$this->gestao}/cancelar";

        $this->post($url)->assertRedirect('/entrar');
        $this->actingAs(User::factory()->create())->post($url)->assertForbidden();
        $this->actingAs(User::factory()->organizador()->create())->post($url)
            ->assertNotFound()->assertDontSee($this->evento->nome);
        $this->post('/organizador/eventos/evt_aaaaaaaaaaaa/cancelar')->assertNotFound();

        $this->assertEquals($this->evento->getAttributes(), $this->evento->fresh()->getAttributes());
        $this->assertSame(StatusIngresso::Confirmado, $ingresso->fresh()->status);
    }

    public function test_evento_e_ingressos_mudam_juntos(): void
    {
        Ingresso::factory()->for($this->evento)->confirmado()->create();
        DB::listen(function ($consulta) {
            if (str_starts_with($consulta->sql, 'update "ingressos"')) {
                throw new RuntimeException('falha no meio');
            }
        });

        try {
            app(CancelarEvento::class)->executar($this->organizador, $this->evento->id);
            $this->fail('A falha deveria aparecer.');
        } catch (RuntimeException) {
            $this->assertSame(Evento::PUBLICADO, $this->evento->fresh()->situacao);
            $this->assertSame(StatusIngresso::Confirmado, $this->evento->ingressos()->sole()->status);
        }
    }

    public function test_trava_o_evento_antes_de_mudar_os_ingressos(): void
    {
        $consultas = [];
        DB::listen(function ($consulta) use (&$consultas) {
            $consultas[] = $consulta->sql;
        });

        app(CancelarEvento::class)->executar($this->organizador, $this->evento->id);

        $this->assertStringContainsString('from "eventos"', $consultas[0]);
        $this->assertStringEndsWith('for update', $consultas[0]);
        $this->assertStringStartsWith('update "eventos"', $consultas[1]);
        $this->assertStringStartsWith('update "ingressos"', $consultas[2]);
    }
}
