<?php

namespace Tests\Feature;

use App\Enums\StatusIngresso;
use App\Models\Evento;
use App\Models\Ingresso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ApiDeParceirosTest extends TestCase
{
    use RefreshDatabase;

    private const APROVA = '4000000000000001';

    private const RECUSA_LENTO = '4000000000000004';

    private const CORPO = ['buyerEmail' => 'cliente@parceiro.test', 'cardNumber' => self::APROVA];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2030-05-10 12:00:00');
        $this->withHeader('X-Api-Key', 'catraca-parceiro-local');
    }

    /** Avança o relógio e processa o que a fila já pode entregar. */
    private function passar(int $segundos): void
    {
        $this->travel($segundos)->seconds();
        $this->artisan('queue:work', ['--stop-when-empty' => true]);
    }

    private function comprar(string $eventoId, array $corpo = self::CORPO): TestResponse
    {
        return $this->postJson("/api/partner/events/{$eventoId}/purchases", $corpo);
    }

    /** Envia o corpo como texto, para testar o que não é um JSON válido. */
    private function comprarComTexto(string $eventoId, string $corpo): TestResponse
    {
        return $this->call(
            'POST',
            "/api/partner/events/{$eventoId}/purchases",
            server: $this->transformHeadersToServerVars(['Content-Type' => 'application/json']),
            content: $corpo,
        );
    }

    private function vagasNaApi(): int
    {
        return $this->getJson('/api/partner/events')->json('0.availableSeats');
    }

    #[TestWith([null])]
    #[TestWith([''])]
    #[TestWith(['errada'])]
    public function test_sem_a_chave_certa_responde_401_antes_de_qualquer_outro_erro(?string $chave): void
    {
        $this->flushHeaders();
        $cabecalhos = $chave === null ? [] : ['X-Api-Key' => $chave];
        $evento = Evento::factory()->publicado()->create();
        $ingresso = Ingresso::factory()->create();

        $respostas = [
            $this->getJson('/api/partner/events', $cabecalhos),
            $this->postJson("/api/partner/events/{$evento->id}/purchases", self::CORPO, $cabecalhos),
            $this->postJson('/api/partner/events/nao-existe/purchases', [], $cabecalhos),
            $this->getJson("/api/partner/tickets/{$ingresso->id}", $cabecalhos),
            $this->getJson('/api/partner/tickets/nao-existe', $cabecalhos),
            $this->getJson('/api/partner/tickets/', $cabecalhos),
            $this->getJson('/api/partner/tickets/%FF', $cabecalhos),
            $this->postJson('/api/partner/events//purchases', [], $cabecalhos),
            $this->postJson('/api/partner/events/%FF/purchases', [], $cabecalhos),
        ];

        foreach ($respostas as $resposta) {
            $resposta->assertUnauthorized()->assertExactJson(['error' => 'unauthorized']);
        }

        $this->assertDatabaseCount('ingressos', 1);
    }

    public function test_lista_os_eventos_a_venda_por_ordem_de_inicio(): void
    {
        $this->getJson('/api/partner/events')->assertOk()->assertExactJson([]);

        $depois = Evento::factory()->publicado()->create(['inicio' => '2030-12-06 20:30', 'preco_centavos' => 1]);
        $antes = Evento::factory()->publicado()->create([
            'nome' => 'Noite de jazz', 'inicio' => '2030-12-05 21:00', 'lotacao' => 2, 'preco_centavos' => 10000,
        ]);
        Evento::factory()->cancelado()->create();

        $this->getJson('/api/partner/events')->assertOk()->assertJsonCount(2)
            ->assertJsonPath('1.id', $depois->id)
            ->assertJsonPath('0', [
                'id' => $antes->id,
                'name' => 'Noite de jazz',
                'startsAt' => '2030-12-05T21:00:00-03:00',
                'priceCents' => 10000,
                'availableSeats' => 2,
            ]);
    }

    public function test_rascunho_so_aparece_e_vende_depois_de_publicado(): void
    {
        $evento = Evento::factory()->create();
        $this->getJson('/api/partner/events')->assertExactJson([]);
        $this->comprar($evento->id)->assertNotFound()->assertExactJson(['error' => 'event_not_available']);

        $this->actingAs($evento->organizador)->post("/organizador/eventos/{$evento->id}/publicar");

        $this->getJson('/api/partner/events')->assertJsonPath('0.id', $evento->id)->assertJsonPath('0.priceCents', 10000);
        $this->comprar($evento->id)->assertAccepted();
    }

    public function test_compra_nasce_pendente_e_a_consulta_mostra_a_confirmacao(): void
    {
        $evento = Evento::factory()->publicado()->create();

        $resposta = $this->comprar($evento->id, ['buyerEmail' => 'Cliente@Parceiro.test', 'cardNumber' => self::APROVA]);

        $ingresso = Ingresso::sole();
        $resposta->assertAccepted()->assertExactJson([
            'ticketId' => $ingresso->id, 'code' => $ingresso->codigo, 'status' => 'pending',
        ]);
        $this->assertNull($ingresso->comprador_id);
        $this->assertSame('cliente@parceiro.test', $ingresso->comprador_email);

        $consulta = "/api/partner/tickets/{$ingresso->id}";
        $this->getJson($consulta)->assertJsonPath('status', 'pending');
        $this->passar(3);
        $this->getJson($consulta)->assertOk()->assertExactJson([
            'ticketId' => $ingresso->id,
            'code' => $ingresso->codigo,
            'eventId' => $evento->id,
            'status' => 'confirmed',
            'checkedIn' => false,
        ]);
    }

    #[DataProvider('corposInvalidos')]
    public function test_corpo_invalido_responde_422_sem_criar_ingresso(string $corpo): void
    {
        $evento = Evento::factory()->publicado()->create();

        $this->comprarComTexto($evento->id, $corpo)
            ->assertUnprocessable()->assertExactJson(['error' => 'invalid_request']);

        $this->assertDatabaseCount('ingressos', 0);
        $this->assertDatabaseCount('jobs', 0);
    }

    public static function corposInvalidos(): array
    {
        $com = fn (array $campos) => [json_encode($campos + self::CORPO)];

        return [
            'sem corpo' => [''],
            'JSON quebrado' => ['{"buyerEmail":'],
            'JSON que não é objeto' => ['"texto"'],
            'formulário' => ['buyerEmail=cliente@parceiro.test&cardNumber='.self::APROVA],
            'sem e-mail' => [json_encode(['cardNumber' => self::APROVA])],
            'sem cartão' => [json_encode(['buyerEmail' => 'cliente@parceiro.test'])],
            'e-mail mal formado' => $com(['buyerEmail' => 'cliente@']),
            'e-mail com byte nulo' => $com(['buyerEmail' => "cliente@parceiro.test\0a"]),
            'e-mail em lista' => $com(['buyerEmail' => ['cliente@parceiro.test']]),
            'e-mail numérico' => $com(['buyerEmail' => 1]),
            'cartão curto' => $com(['cardNumber' => '123']),
            'cartão de 17 dígitos' => $com(['cardNumber' => '40000000000000001']),
            'cartão com letras' => $com(['cardNumber' => '400000000000000a']),
            'cartão como número' => $com(['cardNumber' => 4000000000000001]),
        ];
    }

    public function test_campos_fora_do_corpo_json_nao_contam(): void
    {
        $evento = Evento::factory()->publicado()->create();
        $rota = "/api/partner/events/{$evento->id}/purchases";

        $this->post($rota, self::CORPO)->assertUnprocessable();
        $this->postJson($rota.'?'.http_build_query(self::CORPO))->assertUnprocessable();

        $this->assertDatabaseCount('ingressos', 0);
    }

    public function test_corpo_e_conferido_antes_do_evento_e_das_vagas(): void
    {
        $esgotado = Evento::factory()->publicado()->create(['lotacao' => 1]);
        Ingresso::factory()->for($esgotado)->create();

        foreach (['evt_aaaaaaaaaaaa', 'nao-existe', '', '%FF', $esgotado->id] as $id) {
            $this->comprar($id, [])->assertUnprocessable()->assertExactJson(['error' => 'invalid_request']);
        }

        $this->comprar($esgotado->id)->assertConflict()->assertExactJson(['error' => 'sold_out']);
    }

    public function test_evento_fora_de_venda_responde_404_mesmo_sem_vaga(): void
    {
        $cancelado = Evento::factory()->cancelado()->create(['lotacao' => 1]);
        Ingresso::factory()->for($cancelado)->create();
        $publicado = Evento::factory()->publicado()->create();
        $ids = [
            $cancelado->id, 'evt_aaaaaaaaaaaa', '', '1', 'a%2Fb', '%FF', 'abc%C3', 'a%2F%FF',
            strtoupper($publicado->id), $publicado->id.'%00', $publicado->id.'%FF',
        ];

        foreach ($ids as $id) {
            $this->comprar($id)->assertNotFound()->assertExactJson(['error' => 'event_not_available']);
        }

        $this->assertDatabaseCount('ingressos', 1);
    }

    public function test_compra_pendente_ocupa_a_ultima_vaga_e_a_recusa_devolve(): void
    {
        $evento = Evento::factory()->publicado()->create(['lotacao' => 1]);

        $ingressoId = $this->comprar($evento->id, ['cardNumber' => self::RECUSA_LENTO] + self::CORPO)->json('ticketId');

        $this->assertSame(0, $this->vagasNaApi());
        $this->comprar($evento->id)->assertConflict()->assertExactJson(['error' => 'sold_out']);
        $this->get('/')->assertSee('Ingressos esgotados');

        $this->passar(37);
        $this->getJson("/api/partner/tickets/{$ingressoId}")->assertJsonPath('status', 'declined');
        $this->assertSame(1, $this->vagasNaApi());
        $this->get('/')->assertDontSee('Ingressos esgotados');
    }

    public function test_consulta_ingresso_comprado_na_vitrine(): void
    {
        $evento = Evento::factory()->publicado()->create();
        $this->actingAs(User::factory()->create())
            ->post("/eventos/{$evento->id}/comprar", ['cartao' => self::APROVA]);
        $ingresso = Ingresso::sole();

        $this->get('/meus-ingressos')->assertSee($ingresso->codigo);
        $this->getJson("/api/partner/tickets/{$ingresso->id}")->assertOk()->assertExactJson([
            'ticketId' => $ingresso->id,
            'code' => $ingresso->codigo,
            'eventId' => $evento->id,
            'status' => 'pending',
            'checkedIn' => false,
        ]);
    }

    public function test_consulta_mostra_todos_os_status_e_quem_ja_entrou(): void
    {
        foreach (StatusIngresso::cases() as $status) {
            $ingresso = Ingresso::factory()->status($status)->create();
            $this->getJson("/api/partner/tickets/{$ingresso->id}")->assertJsonPath('status', $status->value);
        }

        $ingresso->utilizado_em = now();
        $ingresso->save();
        $this->getJson("/api/partner/tickets/{$ingresso->id}")->assertJsonPath('checkedIn', true);
    }

    public function test_ingresso_inexistente_responde_404_em_qualquer_formato_de_id(): void
    {
        $ingresso = Ingresso::factory()->create();

        foreach (['tkt_aaaaaaaaaaaa', '', '1', 'a%2Fb', '%FF', 'abc%C3', $ingresso->id.'%00', $ingresso->id.'%FF'] as $id) {
            $this->getJson("/api/partner/tickets/{$id}")
                ->assertNotFound()->assertExactJson(['error' => 'ticket_not_found']);
        }
    }

    public function test_corpo_grande_demais_responde_em_json_depois_de_conferir_a_chave(): void
    {
        $evento = Evento::factory()->publicado()->create();
        $this->withServerVariables(['CONTENT_LENGTH' => 9_000_000]);

        $this->comprar($evento->id)->assertUnprocessable()->assertExactJson(['error' => 'invalid_request']);

        $this->withHeader('X-Api-Key', 'errada');
        $this->comprar($evento->id)->assertUnauthorized()->assertExactJson(['error' => 'unauthorized']);
        $this->assertDatabaseCount('ingressos', 0);
    }

    public function test_listagem_conta_as_vagas_em_uma_unica_consulta(): void
    {
        Evento::factory()->publicado()->count(5)->create();
        $consultas = 0;
        DB::listen(function () use (&$consultas) {
            $consultas++;
        });

        $this->getJson('/api/partner/events')->assertJsonCount(5);

        $this->assertSame(1, $consultas);
    }
}
