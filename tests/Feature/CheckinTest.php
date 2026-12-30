<?php

namespace Tests\Feature;

use App\Actions\CancelarEvento;
use App\Actions\FazerCheckin;
use App\Enums\StatusIngresso;
use App\Jobs\ReceberRespostaDoGateway;
use App\Models\Evento;
use App\Models\Ingresso;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CheckinTest extends TestCase
{
    use RefreshDatabase;

    private const CAMPO = 'name="codigo"';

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

    private function ingresso(StatusIngresso $status = StatusIngresso::Confirmado, ?string $utilizadoEm = null): Ingresso
    {
        $ingresso = Ingresso::factory()->for($this->evento)->status($status)->create();
        $ingresso->utilizado_em = $utilizadoEm;
        $ingresso->save();

        return $ingresso->fresh();
    }

    /** Envia o código e devolve a página de gestão que aparece em seguida. */
    private function conferir(mixed $codigo, string $mensagem): TestResponse
    {
        $this->actingAs($this->organizador)->post("{$this->gestao}/check-in", ['codigo' => $codigo])
            ->assertRedirect($this->gestao)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('checkin.mensagem', $mensagem);

        return $this->get($this->gestao)->assertOk()->assertSee("<strong>{$mensagem}</strong>", false);
    }

    private function assertNaoMudou(Ingresso ...$ingressos): void
    {
        foreach ($ingressos as $ingresso) {
            $this->assertEquals($ingresso->getAttributes(), $ingresso->fresh()->getAttributes());
        }
    }

    public function test_codigo_confirmado_entra_uma_vez(): void
    {
        $ingresso = $this->ingresso();

        $this->conferir($ingresso->codigo, 'Entrada liberada')->assertSee("Código {$ingresso->codigo}:");

        $entrada = $ingresso->fresh();
        $this->assertSame('2030-05-10 12:00:00', $entrada->utilizado_em->toDateTimeString());
        $this->assertSame(StatusIngresso::Confirmado, $entrada->status);

        $this->travel(5)->minutes();
        $this->conferir($ingresso->codigo, 'Ingresso já utilizado');
        $this->assertNaoMudou($entrada);
    }

    public function test_aceita_minusculas_e_espacos_nas_pontas(): void
    {
        $ingresso = $this->ingresso();

        $this->conferir('  '.strtolower($ingresso->codigo).' ', 'Entrada liberada');

        $this->assertNotNull($ingresso->fresh()->utilizado_em);
    }

    #[DataProvider('codigosInexistentes')]
    public function test_codigo_inexistente_e_invalido(mixed $codigo): void
    {
        $ingresso = $this->ingresso();

        $this->conferir($codigo, 'Ingresso inválido para este evento');

        $this->assertNaoMudou($ingresso);
    }

    public static function codigosInexistentes(): array
    {
        return [
            'desconhecido' => ['ZZZZZZZZ'],
            'vazio' => [''],
            'só espaços' => ['   '],
            'ausente' => [null],
            'lista' => [['ZZZZZZZZ']],
            'longo' => [str_repeat('Z', 5000)],
        ];
    }

    public function test_codigo_de_outro_evento_e_invalido(): void
    {
        $doMesmoOrganizador = Ingresso::factory()->confirmado()
            ->for(Evento::factory()->for($this->organizador, 'organizador')->publicado())->create()->fresh();
        $deOutroOrganizador = Ingresso::factory()->confirmado()->create()->fresh();

        $this->conferir($doMesmoOrganizador->codigo, 'Ingresso inválido para este evento');
        $this->conferir($deOutroOrganizador->codigo, 'Ingresso inválido para este evento');

        $this->assertNaoMudou($doMesmoOrganizador, $deOutroOrganizador);
    }

    #[TestWith(["\0"])]
    #[TestWith(["\xff"])]
    public function test_texto_com_caractere_invalido_volta_para_a_gestao(string $caractere): void
    {
        $ingresso = $this->ingresso();

        $this->actingAs($this->organizador)->from($this->gestao)
            ->post("{$this->gestao}/check-in", ['codigo' => "{$ingresso->codigo}{$caractere}A"])
            ->assertRedirect($this->gestao)
            ->assertSessionHasErrors('codigo');

        $this->assertNaoMudou($ingresso);
    }

    public function test_so_ingresso_confirmado_entra(): void
    {
        $pendente = $this->ingresso(StatusIngresso::Pendente);
        $recusado = $this->ingresso(StatusIngresso::Recusado);

        $this->conferir($pendente->codigo, 'Ingresso não confirmado');
        $this->conferir($recusado->codigo, 'Ingresso não confirmado');
        $this->assertNaoMudou($pendente, $recusado);

        ReceberRespostaDoGateway::dispatchSync($pendente->id, true);
        $this->conferir($pendente->codigo, 'Entrada liberada');
    }

    public function test_ingresso_vendido_pela_api_entra(): void
    {
        $chave = ['X-Api-Key' => config('parceiros.chave')];
        $compra = $this->postJson("/api/partner/events/{$this->evento->id}/purchases", [
            'buyerEmail' => 'ana@example.com', 'cardNumber' => '4000000000000001',
        ], $chave)->assertAccepted();
        $consulta = "/api/partner/tickets/{$compra['ticketId']}";

        $this->travel(5)->seconds();
        $this->artisan('queue:work', ['--stop-when-empty' => true]);
        $this->getJson($consulta, $chave)->assertJson(['status' => 'confirmed', 'checkedIn' => false]);

        $this->conferir($compra['code'], 'Entrada liberada');

        $this->getJson($consulta, $chave)->assertJson(['status' => 'confirmed', 'checkedIn' => true]);
    }

    public function test_evento_cancelado_recusa_qualquer_ingresso_dele(): void
    {
        $this->ingresso();
        $this->ingresso(utilizadoEm: '2030-05-10 11:30:00');
        $this->ingresso(StatusIngresso::Pendente);
        $this->ingresso(StatusIngresso::Recusado);
        app(CancelarEvento::class)->executar($this->organizador, $this->evento->id);
        $ingressos = $this->evento->ingressos()->get();

        foreach ($ingressos as $ingresso) {
            $this->conferir($ingresso->codigo, 'Evento cancelado')->assertDontSee(self::CAMPO, false);
        }

        // A situação anterior da lista continua valendo.
        $deOutroEvento = Ingresso::factory()->confirmado()->create()->fresh();
        $this->conferir('ZZZZZZZZ', 'Ingresso inválido para este evento');
        $this->conferir($deOutroEvento->codigo, 'Ingresso inválido para este evento');

        $this->assertNaoMudou($deOutroEvento, ...$ingressos);
    }

    public function test_campo_aparece_so_no_evento_publicado(): void
    {
        $rascunho = Evento::factory()->for($this->organizador, 'organizador')->create();
        $cancelado = Evento::factory()->for($this->organizador, 'organizador')->cancelado()->create();

        $this->actingAs($this->organizador)->get($this->gestao)
            ->assertSee(['<h2>Check-in</h2>', self::CAMPO], false)->assertDontSee('autofocus');
        $this->get("/organizador/eventos/{$rascunho->id}")->assertOk()
            ->assertDontSee(['<h2>Check-in</h2>', self::CAMPO], false);
        $this->get("/organizador/eventos/{$cancelado->id}")->assertOk()
            ->assertSee('Evento cancelado')->assertDontSee(['<h2>Check-in</h2>', self::CAMPO], false);
    }

    public function test_campo_volta_vazio_e_com_o_foco(): void
    {
        $pagina = $this->conferir($this->ingresso()->codigo, 'Entrada liberada')->getContent();

        $this->assertSame(1, preg_match('/<input name="codigo"[^>]*>/', $pagina, $campo));
        $this->assertStringContainsString('autofocus', $campo[0]);
        $this->assertStringNotContainsString('value=', $campo[0]);
        $this->get($this->gestao)->assertDontSee('Entrada liberada');
    }

    public function test_so_o_dono_faz_o_checkin(): void
    {
        $ingresso = $this->ingresso();
        $url = "{$this->gestao}/check-in";
        $dados = ['codigo' => $ingresso->codigo];

        $this->post($url, $dados)->assertRedirect('/entrar');
        $this->actingAs(User::factory()->create())->post($url, $dados)->assertForbidden();
        $this->actingAs(User::factory()->organizador()->create())->post($url, $dados)
            ->assertNotFound()->assertDontSee($this->evento->nome);
        $this->post('/organizador/eventos/evt_aaaaaaaaaaaa/check-in', $dados)->assertNotFound();

        $this->assertNaoMudou($ingresso);
    }

    public function test_trava_o_evento_antes_do_ingresso(): void
    {
        $codigo = $this->ingresso()->codigo;
        $consultas = [];
        DB::listen(function ($consulta) use (&$consultas) {
            $consultas[] = $consulta->sql;
        });

        app(FazerCheckin::class)->executar($this->organizador, $this->evento->id, $codigo);

        $this->assertStringContainsString('from "eventos"', $consultas[0]);
        $this->assertStringEndsWith('for update', $consultas[0]);
        $this->assertStringContainsString('from "ingressos"', $consultas[1]);
        $this->assertStringEndsWith('for update', $consultas[1]);
        $this->assertStringStartsWith('update "ingressos"', $consultas[2]);
    }
}
