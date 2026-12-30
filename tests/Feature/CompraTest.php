<?php

namespace Tests\Feature;

use App\Actions\ComprarIngresso;
use App\Enums\StatusIngresso;
use App\Exceptions\EventoIndisponivel;
use App\Exceptions\IngressosEsgotados;
use App\Gateway\Gateway;
use App\Jobs\ReceberRespostaDoGateway;
use App\Models\Evento;
use App\Models\Ingresso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class CompraTest extends TestCase
{
    use RefreshDatabase;

    private const APROVA = '4000000000000001';

    private const RECUSA = '4000000000000002';

    private const APROVA_LENTO = '4000000000000003';

    private const RECUSA_LENTO = '4000000000000004';

    private User $participante;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2030-05-10 12:00:00');
        $this->participante = User::factory()->create();
    }

    /** Avança o relógio e processa o que a fila já pode entregar. */
    private function passar(int $segundos): void
    {
        $this->travel($segundos)->seconds();
        $this->artisan('queue:work', ['--stop-when-empty' => true]);
    }

    private function comprar(Evento $evento, string $cartao = self::APROVA): Ingresso
    {
        return app(ComprarIngresso::class)->executar($evento->id, $cartao, 'ana@example.com', $this->participante);
    }

    public function test_conta_recem_criada_compra_e_encontra_o_ingresso(): void
    {
        $evento = Evento::factory()->publicado()->create(['nome' => 'Noite de jazz']);
        $this->post('/cadastro', ['name' => 'Ana', 'email' => 'ana@example.com', 'password' => 'senha-da-ana']);

        $this->get("/eventos/{$evento->id}")->assertSee(['Vagas disponíveis: 10', 'Comprar ingresso']);
        $this->post("/eventos/{$evento->id}/comprar", ['cartao' => self::APROVA])->assertRedirect('/meus-ingressos');

        $ingresso = Ingresso::sole();
        $this->assertMatchesRegularExpression('/^tkt_[a-z0-9]{12}$/', $ingresso->id);
        $this->assertMatchesRegularExpression('/^[2-9A-HJKMNP-Z]{8}$/', $ingresso->codigo);
        $this->assertSame('ana@example.com', $ingresso->comprador_email);
        $this->assertSame(10000, $ingresso->preco_centavos);
        $this->get('/meus-ingressos')->assertSee(['Noite de jazz', $ingresso->codigo, 'pendente', 'R$ 100,00']);

        $this->passar(3);
        $this->get('/meus-ingressos')->assertSee('confirmado')->assertDontSee('pendente');
    }

    #[DataProvider('cartoes')]
    public function test_resposta_do_gateway_segue_o_final_do_cartao(
        string $cartao,
        StatusIngresso $status,
        int $minimo,
        int $maximo,
    ): void {
        $evento = Evento::factory()->publicado()->create(['lotacao' => 1]);
        $ingresso = $this->comprar($evento, $cartao);

        $atraso = DB::table('jobs')->value('available_at') - now()->getTimestamp();
        $this->assertGreaterThanOrEqual($minimo, $atraso);
        $this->assertLessThanOrEqual($maximo, $atraso);

        $this->passar($minimo - 1);
        $this->assertSame(StatusIngresso::Pendente, $ingresso->fresh()->status);
        $this->assertSame(0, $evento->vagasDisponiveis());

        $this->passar($maximo - $minimo + 1);
        $this->assertSame($status, $ingresso->fresh()->status);
        $this->assertSame($status === StatusIngresso::Confirmado ? 0 : 1, $evento->vagasDisponiveis());
        $this->assertDatabaseCount('jobs', 0);
    }

    public static function cartoes(): array
    {
        return [
            'final 0001' => [self::APROVA, StatusIngresso::Confirmado, 3, 3],
            'final 0002' => [self::RECUSA, StatusIngresso::Recusado, 3, 3],
            'final 0003' => [self::APROVA_LENTO, StatusIngresso::Confirmado, 32, 37],
            'final 0004' => [self::RECUSA_LENTO, StatusIngresso::Recusado, 32, 37],
            'final não listado' => ['4000000000001234', StatusIngresso::Recusado, 3, 3],
        ];
    }

    public function test_cartao_lento_nao_atrasa_os_outros(): void
    {
        $evento = Evento::factory()->publicado()->create();
        $lento = $this->comprar($evento, self::APROVA_LENTO);
        $rapido = $this->comprar($evento);

        $this->passar(3);

        $this->assertSame(StatusIngresso::Confirmado, $rapido->fresh()->status);
        $this->assertSame(StatusIngresso::Pendente, $lento->fresh()->status);
    }

    #[DataProvider('cartoesInvalidos')]
    public function test_rejeita_cartao_invalido_sem_guardar_o_numero(mixed $cartao): void
    {
        $evento = Evento::factory()->publicado()->create();
        $pagina = "/eventos/{$evento->id}";

        $this->actingAs($this->participante)->from($pagina)->post("{$pagina}/comprar", ['cartao' => $cartao])
            ->assertRedirect($pagina)
            ->assertSessionHasErrors('cartao')
            ->assertSessionMissing('_old_input.cartao');

        $this->assertDatabaseCount('ingressos', 0);
        $this->assertDatabaseCount('jobs', 0);
        $this->get($pagina)->assertOk();
    }

    public static function cartoesInvalidos(): array
    {
        return [
            'vazio' => [''],
            '15 dígitos' => ['400000000000001'],
            '17 dígitos' => ['40000000000000001'],
            'letras' => ['400000000000000a'],
            'espaços no meio' => ['4000 0000 0000 0001'],
            'dígitos de outro alfabeto' => ['400000000000000١'],
            'lista' => [[self::APROVA]],
            'byte nulo' => ["40000000\x0000000001"],
        ];
    }

    public function test_numero_do_cartao_nao_fica_na_sessao_quando_o_erro_e_em_outro_campo(): void
    {
        $evento = Evento::factory()->publicado()->create();

        $this->actingAs($this->participante)
            ->post("/eventos/{$evento->id}/comprar", ['cartao' => self::APROVA, 'outro' => "a\0b"])
            ->assertSessionHasErrors('outro');

        $this->assertStringNotContainsString(self::APROVA, serialize(session()->all()));
    }

    public function test_numero_do_cartao_nao_vai_para_o_ingresso_nem_para_a_fila(): void
    {
        $this->comprar(Evento::factory()->publicado()->create());

        $gravado = json_encode([DB::table('ingressos')->get(), DB::table('jobs')->get()]);
        $this->assertStringNotContainsString(self::APROVA, $gravado);
    }

    public function test_pendente_e_confirmado_esgotam_as_vagas(): void
    {
        $evento = Evento::factory()->publicado()->create(['lotacao' => 2]);
        $pagina = "/eventos/{$evento->id}";
        $this->actingAs($this->participante);

        $this->post("{$pagina}/comprar", ['cartao' => self::APROVA]);
        $this->passar(3);
        $this->get('/')->assertSee('Vagas disponíveis: 1')->assertDontSee('Ingressos esgotados');

        $this->post("{$pagina}/comprar", ['cartao' => self::RECUSA]);
        $this->get('/')->assertSee('Ingressos esgotados');
        $this->get($pagina)->assertSee('Ingressos esgotados')->assertDontSee('Comprar ingresso');

        $this->post("{$pagina}/comprar", ['cartao' => self::APROVA])
            ->assertRedirect($pagina)
            ->assertSessionHasErrors(['evento' => 'Ingressos esgotados']);
        $this->assertDatabaseCount('ingressos', 2);

        // O segundo cartão é recusado, e a vaga volta.
        $this->passar(3);
        $this->get('/')->assertSee('Vagas disponíveis: 1')->assertDontSee('Ingressos esgotados');
    }

    public function test_so_pendente_e_confirmado_ocupam_vaga(): void
    {
        $evento = Evento::factory()->publicado()->create(['lotacao' => 10]);

        foreach (StatusIngresso::cases() as $status) {
            Ingresso::factory()->for($evento)->status($status)->create();
        }

        foreach ([$evento->fresh(), Evento::comVagas()->find($evento->id)] as $consultado) {
            $this->assertSame(2, $consultado->vagasOcupadas());
            $this->assertSame(8, $consultado->vagasDisponiveis());
        }

        $evento->situacao = Evento::CANCELADO;
        $this->assertSame(0, $evento->vagasDisponiveis());
    }

    public function test_vitrine_conta_as_vagas_sem_consultar_evento_por_evento(): void
    {
        Evento::factory()->publicado()->count(5)->create();
        $consultas = 0;
        DB::listen(function () use (&$consultas) {
            $consultas++;
        });

        $this->get('/')->assertOk();

        $this->assertSame(1, $consultas);
    }

    public function test_so_vende_evento_publicado(): void
    {
        $this->actingAs($this->participante);
        $ids = [
            Evento::factory()->create()->id,
            Evento::factory()->cancelado()->create()->id,
            'evt_aaaaaaaaaaaa',
        ];

        foreach ($ids as $id) {
            $this->post("/eventos/{$id}/comprar", ['cartao' => self::APROVA])->assertNotFound();
        }

        $this->assertDatabaseCount('ingressos', 0);
        $this->expectException(EventoIndisponivel::class);
        app(ComprarIngresso::class)->executar($ids[0], self::APROVA, 'ana@example.com');
    }

    public function test_compra_sem_participante_guarda_so_o_email(): void
    {
        $evento = Evento::factory()->publicado()->create(['lotacao' => 1]);

        $ingresso = app(ComprarIngresso::class)->executar($evento->id, self::APROVA, 'cliente@parceiro.test');
        $this->assertNull($ingresso->fresh()->comprador_id);
        $this->assertSame('cliente@parceiro.test', $ingresso->fresh()->comprador_email);

        $this->expectException(IngressosEsgotados::class);
        $this->comprar($evento);
    }

    public function test_visitante_e_organizador_nao_compram(): void
    {
        $evento = Evento::factory()->publicado()->create();
        $pagina = "/eventos/{$evento->id}";

        $this->get($pagina)->assertOk()->assertSee('Entre na sua conta')->assertDontSee('Comprar ingresso');
        $this->post("{$pagina}/comprar", ['cartao' => self::APROVA])->assertRedirect('/entrar');
        $this->get('/meus-ingressos')->assertRedirect('/entrar');

        $this->actingAs($evento->organizador);
        $this->get($pagina)->assertOk()->assertDontSee('Comprar ingresso');
        $this->post("{$pagina}/comprar", ['cartao' => self::APROVA])->assertForbidden();
        $this->get('/meus-ingressos')->assertForbidden();

        $this->assertDatabaseCount('ingressos', 0);
    }

    public function test_meus_ingressos_mostra_so_os_proprios_do_mais_novo_para_o_mais_antigo(): void
    {
        $antigo = Ingresso::factory()->for($this->participante, 'comprador')->confirmado()->create();
        $this->travel(1)->milliseconds();
        $novo = Ingresso::factory()->for($this->participante, 'comprador')->create();
        $deOutro = Ingresso::factory()->create();

        $this->actingAs($this->participante)->get('/meus-ingressos')->assertOk()
            ->assertSeeInOrder([$novo->evento->nome, 'pendente', $novo->codigo, $antigo->evento->nome, 'confirmado', $antigo->codigo])
            ->assertDontSee($deOutro->codigo);
    }

    public function test_resposta_do_gateway_nao_muda_ingresso_que_ja_saiu_de_pendente(): void
    {
        $cancelado = $this->comprar(Evento::factory()->publicado()->create());
        $cancelado->status = StatusIngresso::Cancelado;
        $cancelado->save();
        $this->passar(3);
        $this->assertSame(StatusIngresso::Cancelado, $cancelado->fresh()->status);

        $confirmado = Ingresso::factory()->confirmado()->create();
        ReceberRespostaDoGateway::dispatchSync($confirmado->id, false);
        $this->assertSame(StatusIngresso::Confirmado, $confirmado->fresh()->status);
    }

    public function test_compra_e_cobranca_sao_gravadas_juntas(): void
    {
        $evento = Evento::factory()->publicado()->create();

        DB::beginTransaction();
        $this->comprar($evento);
        $this->assertDatabaseCount('jobs', 1);
        DB::rollBack();
        $this->assertDatabaseCount('ingressos', 0);
        $this->assertDatabaseCount('jobs', 0);

        $this->mock(Gateway::class)->shouldReceive('cobrar')->andThrow(new RuntimeException('fora do ar'));

        try {
            $this->comprar($evento);
            $this->fail('A falha do gateway deveria aparecer.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('ingressos', 0);
        }
    }

    public function test_falha_passageira_e_tentada_de_novo(): void
    {
        $ingresso = $this->comprar(Evento::factory()->publicado()->create());
        $falhas = 1;
        Ingresso::updating(function () use (&$falhas) {
            if ($falhas-- > 0) {
                throw new RuntimeException('falha passageira');
            }
        });

        $this->passar(3);
        $this->assertSame(StatusIngresso::Pendente, $ingresso->fresh()->status);

        $this->passar(1);
        $this->assertSame(StatusIngresso::Confirmado, $ingresso->fresh()->status);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    public function test_compra_e_resposta_travam_o_evento_antes_de_tudo(): void
    {
        $evento = Evento::factory()->publicado()->create();
        $consultas = [];
        DB::listen(function ($consulta) use (&$consultas) {
            $consultas[] = $consulta->sql;
        });

        $ingresso = $this->comprar($evento);
        $this->assertStringContainsString('from "eventos"', $consultas[0]);
        $this->assertStringEndsWith('for update', $consultas[0]);
        $this->assertStringContainsString('count(*)', $consultas[1]);

        $consultas = [];
        ReceberRespostaDoGateway::dispatchSync($ingresso->id, true);
        $travas = array_values(array_filter($consultas, fn (string $sql) => str_ends_with($sql, 'for update')));
        $this->assertCount(2, $travas);
        $this->assertStringContainsString('from "eventos"', $travas[0]);
        $this->assertStringContainsString('from "ingressos"', $travas[1]);
    }

    public function test_lotacao_nao_fica_abaixo_das_vagas_ocupadas(): void
    {
        $evento = Evento::factory()->publicado()->create(['lotacao' => 5]);
        Ingresso::factory()->for($evento)->create();
        Ingresso::factory()->for($evento)->confirmado()->create();
        Ingresso::factory()->for($evento)->status(StatusIngresso::Recusado)->create();
        $gestao = "/organizador/eventos/{$evento->id}";
        $dados = ['nome' => 'Outro nome', 'inicio' => '2030-06-10T20:30', 'local' => 'Bar', 'preco' => '100,00'];
        $this->actingAs($evento->organizador);

        $this->from($gestao)->put($gestao, $dados + ['lotacao' => '1'])
            ->assertRedirect($gestao)->assertSessionHasErrors('lotacao');
        $this->assertSame($evento->nome, $evento->fresh()->nome);
        $this->assertSame(5, $evento->fresh()->lotacao);

        foreach ([2, 3] as $lotacao) {
            $this->put($gestao, $dados + ['lotacao' => (string) $lotacao])->assertSessionHasNoErrors();
            $this->assertSame($lotacao, $evento->fresh()->lotacao);
        }
    }

    public function test_mudanca_de_preco_vale_so_para_as_proximas_compras(): void
    {
        $evento = Evento::factory()->publicado()->create();
        $antigo = $this->comprar($evento);

        $this->actingAs($evento->organizador)->put("/organizador/eventos/{$evento->id}", [
            'nome' => 'Show', 'inicio' => '2030-06-10T20:30', 'local' => 'Bar', 'lotacao' => '10', 'preco' => '150,00',
        ])->assertSessionHasNoErrors();
        $this->travel(1)->seconds();
        $novo = $this->comprar($evento);

        $this->assertSame(10000, $antigo->fresh()->preco_centavos);
        $this->assertSame(15000, $novo->fresh()->preco_centavos);
        $this->actingAs($this->participante)->get('/meus-ingressos')->assertSeeInOrder(['R$ 150,00', 'R$ 100,00']);
    }
}
