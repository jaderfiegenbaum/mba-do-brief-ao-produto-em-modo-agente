<?php

namespace Tests\Feature;

use App\Enums\StatusIngresso;
use App\Models\Evento;
use App\Models\Ingresso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PainelTest extends TestCase
{
    use RefreshDatabase;

    private const APROVA = '4000000000000001';

    private const RECUSA = '4000000000000002';

    private const APROVA_LENTO = '4000000000000003';

    private const CHAVE = ['X-Api-Key' => 'catraca-parceiro-local'];

    private User $organizador;

    private Evento $evento;

    private string $gestao;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2030-05-10 12:00:00');
        $this->organizador = User::factory()->organizador()->create();
        $this->evento = $this->novoEvento(['lotacao' => 4]);
        $this->gestao = "/organizador/eventos/{$this->evento->id}";
    }

    private function novoEvento(array $dados = []): Evento
    {
        return Evento::factory()->for($this->organizador, 'organizador')->publicado()->create($dados)->fresh();
    }

    private function ingressos(StatusIngresso $status, int $quantos = 1, ?Evento $evento = null): void
    {
        Ingresso::factory()->count($quantos)->for($evento ?? $this->evento)->status($status)->create();
    }

    private function comprarNaVitrine(string $cartao): void
    {
        $this->actingAs(User::factory()->create())
            ->post("/eventos/{$this->evento->id}/comprar", ['cartao' => $cartao])
            ->assertRedirect('/meus-ingressos');
    }

    private function comprarNaApi(string $cartao): TestResponse
    {
        return $this->postJson("/api/partner/events/{$this->evento->id}/purchases", [
            'buyerEmail' => 'ana@example.com', 'cardNumber' => $cartao,
        ], self::CHAVE);
    }

    /** Avança o relógio e processa o que a fila já pode entregar. */
    private function passar(int $segundos): void
    {
        $this->travel($segundos)->seconds();
        $this->artisan('queue:work', ['--stop-when-empty' => true]);
    }

    /** Confere os seis números, na ordem em que aparecem na tela. */
    private function assertPainel(
        int $confirmados = 0,
        int $pendentes = 0,
        int $checkins = 0,
        int $vagas = 0,
        string $receita = '0,00',
        int $estornados = 0,
        ?Evento $evento = null,
    ): void {
        $id = ($evento ?? $this->evento)->id;

        $this->actingAs($this->organizador)->get("/organizador/eventos/{$id}")->assertOk()->assertSeeInOrder([
            "<li>Confirmados: {$confirmados}</li>",
            "<li>Pendentes: {$pendentes}</li>",
            "<li>Check-ins: {$checkins}</li>",
            "<li>Vagas disponíveis: {$vagas}</li>",
            "<li>Receita: R$ {$receita}</li>",
            "<li>Estornados: {$estornados}</li>",
        ], false);
    }

    public function test_evento_sem_vendas_mostra_tudo_zerado(): void
    {
        $rascunho = Evento::factory()->for($this->organizador, 'organizador')->create(['lotacao' => 7]);

        $this->assertPainel(vagas: 7, evento: $rascunho);
        $this->post("/organizador/eventos/{$rascunho->id}/publicar");
        $this->assertPainel(vagas: 7, evento: $rascunho);
    }

    public function test_cada_status_entra_so_no_proprio_numero(): void
    {
        $evento = $this->novoEvento(['lotacao' => 20]);
        $this->ingressos(StatusIngresso::Confirmado, 5, $evento);
        $this->ingressos(StatusIngresso::Pendente, 4, $evento);
        $this->ingressos(StatusIngresso::Estornado, 3, $evento);
        $this->ingressos(StatusIngresso::Recusado, 2, $evento);
        $this->ingressos(StatusIngresso::Cancelado, 1, $evento);

        $this->assertPainel(
            confirmados: 5, pendentes: 4, vagas: 11, receita: '500,00', estornados: 3, evento: $evento,
        );
    }

    public function test_soma_vitrine_e_api_pelo_preco_pago(): void
    {
        $this->comprarNaVitrine(self::APROVA);
        $this->comprarNaApi(self::APROVA)->assertAccepted();
        $this->assertPainel(pendentes: 2, vagas: 2);
        $this->passar(5);
        $this->assertPainel(confirmados: 2, vagas: 2, receita: '200,00');

        $this->put($this->gestao, [
            'nome' => 'Show', 'inicio' => '2030-06-10T20:30', 'local' => 'Bar', 'lotacao' => '4', 'preco' => '150,00',
        ])->assertSessionHasNoErrors();
        $this->comprarNaApi(self::APROVA)->assertAccepted();
        $this->passar(5);

        $this->assertPainel(confirmados: 3, vagas: 1, receita: '350,00');
        $this->getJson('/api/partner/events', self::CHAVE)->assertJsonPath('0.availableSeats', 1);
    }

    public function test_compra_recusada_ocupa_a_vaga_so_enquanto_esta_pendente(): void
    {
        $this->ingressos(StatusIngresso::Confirmado, 3);

        $this->comprarNaApi(self::RECUSA)->assertAccepted();
        $this->assertPainel(confirmados: 3, pendentes: 1, vagas: 0, receita: '300,00');

        $this->passar(5);
        $this->assertPainel(confirmados: 3, vagas: 1, receita: '300,00');
    }

    public function test_entrada_conta_uma_vez_e_o_ingresso_continua_confirmado(): void
    {
        $this->ingressos(StatusIngresso::Confirmado, 2);
        $codigo = $this->evento->ingressos()->first()->codigo;

        foreach (['Entrada liberada', 'Ingresso já utilizado'] as $mensagem) {
            $this->actingAs($this->organizador)->post("{$this->gestao}/check-in", ['codigo' => $codigo])
                ->assertSessionHas('checkin.mensagem', $mensagem);
            $this->assertPainel(confirmados: 2, checkins: 1, vagas: 2, receita: '200,00');
        }
    }

    public function test_evento_cancelado_mostra_so_os_estornados(): void
    {
        $lento = $this->comprarNaApi(self::APROVA_LENTO)->assertAccepted()['ticketId'];
        $rapido = $this->comprarNaApi(self::APROVA)->assertAccepted()['ticketId'];
        $this->passar(5);
        $this->assertPainel(confirmados: 1, pendentes: 1, vagas: 2, receita: '100,00');

        $this->post("{$this->gestao}/cancelar")->assertSessionHasNoErrors();
        $this->assertPainel(estornados: 1);

        // O gateway ainda responde à compra pendente, e nada pode mudar.
        $this->passar(40);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertPainel(estornados: 1);
        $this->getJson("/api/partner/tickets/{$rapido}", self::CHAVE)->assertJsonPath('status', 'refunded');
        $this->getJson("/api/partner/tickets/{$lento}", self::CHAVE)->assertJsonPath('status', 'cancelled');
        $this->getJson('/api/partner/events', self::CHAVE)->assertExactJson([]);
        $this->comprarNaApi(self::APROVA)->assertNotFound()->assertExactJson(['error' => 'event_not_available']);
    }

    public function test_entrada_de_evento_cancelado_sai_dos_checkins(): void
    {
        $this->ingressos(StatusIngresso::Confirmado, 3);
        $ingresso = $this->evento->ingressos()->first();
        $this->actingAs($this->organizador)->post("{$this->gestao}/check-in", ['codigo' => $ingresso->codigo]);
        $this->assertPainel(confirmados: 3, checkins: 1, vagas: 1, receita: '300,00');

        $this->post("{$this->gestao}/cancelar");

        $this->assertNotNull($ingresso->fresh()->utilizado_em);
        $this->assertPainel(estornados: 3);
    }

    public function test_conta_so_as_vendas_do_proprio_evento(): void
    {
        $outro = $this->novoEvento(['lotacao' => 3, 'preco_centavos' => 2550]);
        $this->ingressos(StatusIngresso::Confirmado, 2);
        $this->ingressos(StatusIngresso::Confirmado, 1, $outro);
        $this->ingressos(StatusIngresso::Pendente, 1, $outro);

        $this->assertPainel(confirmados: 2, vagas: 2, receita: '200,00');
        $this->assertPainel(confirmados: 1, pendentes: 1, vagas: 1, receita: '25,50', evento: $outro);
    }

    #[TestWith([45000, '1.350,00'])]
    #[TestWith([100_000_000, '3.000.000,00'])]
    #[TestWith([33335, '1.000,05'])]
    public function test_receita_aparece_com_ponto_no_milhar(int $preco, string $receita): void
    {
        $evento = $this->novoEvento(['lotacao' => 3, 'preco_centavos' => $preco]);
        $this->ingressos(StatusIngresso::Confirmado, 3, $evento);

        $this->assertPainel(confirmados: 3, receita: $receita, evento: $evento);
    }

    public function test_so_o_dono_ve_o_painel(): void
    {
        $this->ingressos(StatusIngresso::Confirmado);
        $escondido = [$this->evento->nome, 'Confirmados', 'Receita'];

        $this->get($this->gestao)->assertRedirect('/entrar')->assertDontSee($escondido);
        $this->actingAs(User::factory()->create())->get($this->gestao)
            ->assertForbidden()->assertDontSee($escondido);
        $this->actingAs(User::factory()->organizador()->create())->get($this->gestao)
            ->assertNotFound()->assertDontSee($escondido);
    }

    /** Com mais de uma consulta, uma venda feita entre elas deixaria a soma sem fechar. */
    public function test_todos_os_numeros_saem_de_uma_consulta_so(): void
    {
        $this->ingressos(StatusIngresso::Confirmado);
        $this->actingAs($this->organizador);
        $consultas = [];
        DB::listen(function ($consulta) use (&$consultas) {
            if (preg_match('/"(eventos|ingressos)"/', $consulta->sql)) {
                $consultas[] = $consulta->sql;
            }
        });

        $this->assertPainel(confirmados: 1, vagas: 3, receita: '100,00');

        $this->assertCount(1, $consultas, implode("\n", $consultas));
    }
}
