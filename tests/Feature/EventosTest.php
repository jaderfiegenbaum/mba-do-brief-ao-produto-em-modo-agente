<?php

namespace Tests\Feature;

use App\Models\Evento;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventosTest extends TestCase
{
    use RefreshDatabase;

    private User $organizador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2030-05-10 12:00:00');
        $this->organizador = User::factory()->organizador()->create();
    }

    private static function dados(array $mudanca = []): array
    {
        return array_merge([
            'nome' => 'Noite de jazz',
            'inicio' => '2030-06-10T20:30',
            'local' => 'Bar da Praça',
            'lotacao' => '2',
            'preco' => '100,00',
        ], $mudanca);
    }

    public function test_cria_evento_como_rascunho_e_mostra_na_gestao(): void
    {
        $resposta = $this->actingAs($this->organizador)->post('/organizador/eventos', self::dados());

        $evento = Evento::sole();
        $resposta->assertRedirect("/organizador/eventos/{$evento->id}");

        $this->assertMatchesRegularExpression('/^evt_[a-z0-9]{12}$/', $evento->id);
        $this->assertSame(Evento::RASCUNHO, $evento->situacao);
        $this->assertSame(2, $evento->lotacao);
        $this->assertSame(10000, $evento->preco_centavos);

        $this->get("/organizador/eventos/{$evento->id}")->assertOk()
            ->assertSee(['Noite de jazz', '10/06/2030 20:30', 'Bar da Praça', 'Lotação: 2', 'R$ 100,00', 'rascunho']);
        $this->get('/organizador')->assertSee(['Noite de jazz', 'rascunho']);
    }

    #[DataProvider('precosAceitos')]
    public function test_converte_o_preco_para_centavos(string $preco, int $centavos, string $naTela): void
    {
        $this->actingAs($this->organizador)->post('/organizador/eventos', self::dados(['preco' => $preco]));

        $this->assertSame($centavos, Evento::sole()->preco_centavos);
        $this->assertSame($naTela, Evento::sole()->precoFormatado());
    }

    public static function precosAceitos(): array
    {
        return [
            ['100', 10000, '100,00'],
            ['100,00', 10000, '100,00'],
            ['100.00', 10000, '100,00'],
            ['1.000,00', 100000, '1.000,00'],
            ['0,01', 1, '0,01'],
            ['19,99', 1999, '19,99'],
            ['1.000.000,00', 100000000, '1.000.000,00'],
        ];
    }

    #[DataProvider('dadosInvalidos')]
    public function test_criacao_rejeita_dado_invalido(array $mudanca, string $campo): void
    {
        $this->actingAs($this->organizador)->from('/organizador/eventos/novo')
            ->post('/organizador/eventos', self::dados($mudanca))
            ->assertRedirect('/organizador/eventos/novo')
            ->assertSessionHasErrors($campo);

        $this->assertDatabaseCount('eventos', 0);
        $this->get('/organizador/eventos/novo')->assertOk();
    }

    #[DataProvider('dadosInvalidos')]
    public function test_edicao_rejeita_dado_invalido(array $mudanca, string $campo): void
    {
        $evento = Evento::factory()->for($this->organizador, 'organizador')->publicado()->create()->fresh();
        $gestao = "/organizador/eventos/{$evento->id}";

        $this->actingAs($this->organizador)->from($gestao)
            ->put($gestao, self::dados($mudanca))
            ->assertRedirect($gestao)
            ->assertSessionHasErrors($campo);

        $this->assertEquals($evento->getAttributes(), $evento->fresh()->getAttributes());
        $this->get($gestao)->assertOk();
    }

    public static function dadosInvalidos(): array
    {
        return [
            'sem nome' => [['nome' => ''], 'nome'],
            'nome longo' => [['nome' => str_repeat('a', 151)], 'nome'],
            'nome em lista' => [['nome' => ['x']], 'nome'],
            'sem início' => [['inicio' => ''], 'inicio'],
            'início ontem' => [['inicio' => '2030-05-09T12:00'], 'inicio'],
            'início agora' => [['inicio' => '2030-05-10T12:00'], 'inicio'],
            'data que não existe' => [['inicio' => '2030-06-31T20:00'], 'inicio'],
            'sem local' => [['local' => ''], 'local'],
            'sem lotação' => [['lotacao' => ''], 'lotacao'],
            'lotação zero' => [['lotacao' => '0'], 'lotacao'],
            'lotação negativa' => [['lotacao' => '-1'], 'lotacao'],
            'lotação quebrada' => [['lotacao' => '2.5'], 'lotacao'],
            'lotação acima do limite' => [['lotacao' => '100001'], 'lotacao'],
            'sem preço' => [['preco' => ''], 'preco'],
            'preço zero' => [['preco' => '0,00'], 'preco'],
            'preço negativo' => [['preco' => '-10'], 'preco'],
            'preço com texto' => [['preco' => 'dez'], 'preco'],
            'preço com três casas' => [['preco' => '10,001'], 'preco'],
            'preço com ponto e três casas' => [['preco' => '1.000'], 'preco'],
            'preço acima do limite' => [['preco' => '1.000.000,01'], 'preco'],
            'preço que não cabe em um inteiro' => [['preco' => str_repeat('9', 40)], 'preco'],
        ];
    }

    public function test_formulario_volta_com_o_que_foi_digitado(): void
    {
        $this->actingAs($this->organizador)->from('/organizador/eventos/novo')->followingRedirects()
            ->post('/organizador/eventos', self::dados(['preco' => 'dez']))
            ->assertSee(['Informe um preço válido', 'value="Noite de jazz"', 'value="dez"'], false);
    }

    public function test_rascunho_so_aparece_na_vitrine_depois_de_publicado(): void
    {
        $evento = Evento::factory()->for($this->organizador, 'organizador')->create(['nome' => 'Noite de jazz']);

        $this->get('/')->assertOk()->assertDontSee('Noite de jazz');
        $this->get("/eventos/{$evento->id}")->assertNotFound()->assertDontSee('Noite de jazz');

        $this->actingAs($this->organizador)->post("/organizador/eventos/{$evento->id}/publicar")
            ->assertRedirect("/organizador/eventos/{$evento->id}");
        $this->post('/sair');

        foreach (['/', "/eventos/{$evento->id}"] as $pagina) {
            $this->get($pagina)->assertOk()
                ->assertSee(['Noite de jazz', $evento->inicio->format('d/m/Y H:i'), 'Bar do Centro', 'R$ 100,00']);
        }
    }

    public function test_vitrine_segue_a_ordem_de_inicio(): void
    {
        Evento::factory()->publicado()->create(['nome' => 'Segundo', 'inicio' => '2030-08-01 20:00']);
        Evento::factory()->publicado()->create(['nome' => 'Primeiro', 'inicio' => '2030-07-01 20:00']);

        $this->get('/')->assertSeeInOrder(['Primeiro', 'Segundo']);
    }

    public function test_publicar_de_novo_so_mostra_um_aviso(): void
    {
        $evento = Evento::factory()->for($this->organizador, 'organizador')->publicado()->create();

        $this->actingAs($this->organizador)->post("/organizador/eventos/{$evento->id}/publicar")
            ->assertSessionHas('aviso', 'Este evento já estava publicado.');

        $this->assertSame(Evento::PUBLICADO, $evento->fresh()->situacao);
    }

    public function test_edita_evento_publicado(): void
    {
        $evento = Evento::factory()->for($this->organizador, 'organizador')->publicado()->create();

        $this->actingAs($this->organizador)
            ->put("/organizador/eventos/{$evento->id}", self::dados(['lotacao' => '30', 'preco' => '1.250,50']))
            ->assertRedirect("/organizador/eventos/{$evento->id}");

        $this->get("/organizador/eventos/{$evento->id}")
            ->assertSee(['Noite de jazz', '10/06/2030 20:30', 'Bar da Praça', 'Lotação: 30', 'R$ 1.250,50', 'publicado']);
        $this->get('/')->assertSee(['Noite de jazz', '10/06/2030 20:30', 'Bar da Praça', 'R$ 1.250,50']);
    }

    public function test_evento_cancelado_nao_e_editado_publicado_nem_vendido(): void
    {
        $evento = Evento::factory()->for($this->organizador, 'organizador')->cancelado()->create()->fresh();
        $gestao = "/organizador/eventos/{$evento->id}";

        $this->actingAs($this->organizador);
        $this->put($gestao, self::dados())->assertRedirect($gestao)->assertSessionHasErrors('evento');
        $this->post("{$gestao}/publicar")->assertRedirect($gestao)->assertSessionHasErrors('evento');

        $this->assertEquals($evento->getAttributes(), $evento->fresh()->getAttributes());
        $this->get($gestao)->assertOk()->assertDontSee(['Salvar', 'Publicar']);
        $this->get('/')->assertDontSee($evento->nome);
        $this->get("/eventos/{$evento->id}")->assertNotFound();
    }

    public function test_editar_e_publicar_travam_a_linha_do_evento(): void
    {
        $evento = Evento::factory()->for($this->organizador, 'organizador')->create();
        $travas = 0;
        DB::listen(function ($consulta) use (&$travas) {
            $travas += (int) str_ends_with($consulta->sql, 'for update');
        });

        $this->actingAs($this->organizador)->put("/organizador/eventos/{$evento->id}", self::dados());
        $this->assertSame(1, $travas);

        $this->post("/organizador/eventos/{$evento->id}/publicar");
        $this->assertSame(2, $travas);
    }

    public function test_organizador_nao_acessa_evento_de_outro(): void
    {
        $evento = Evento::factory()->create(['nome' => 'Show do A'])->fresh();
        $gestao = "/organizador/eventos/{$evento->id}";

        $this->actingAs($this->organizador);
        $this->get('/organizador')->assertOk()->assertDontSee('Show do A');
        $this->get($gestao)->assertNotFound()->assertDontSee('Show do A');
        $this->put($gestao, self::dados())->assertNotFound()->assertDontSee('Show do A');
        $this->put($gestao, [])->assertNotFound();
        $this->post("{$gestao}/publicar")->assertNotFound()->assertDontSee('Show do A');

        $this->assertEquals($evento->getAttributes(), $evento->fresh()->getAttributes());
    }

    public function test_participante_e_visitante_nao_acessam_a_gestao(): void
    {
        $evento = Evento::factory()->create(['nome' => 'Show do A'])->fresh();
        $gestao = "/organizador/eventos/{$evento->id}";
        $requisicoes = [
            ['get', '/organizador'],
            ['get', '/organizador/eventos/novo'],
            ['get', $gestao],
            ['post', '/organizador/eventos'],
            ['put', $gestao],
            ['post', "{$gestao}/publicar"],
        ];

        foreach ($requisicoes as [$metodo, $url]) {
            $this->call($metodo, $url, self::dados())->assertRedirect('/entrar');
        }

        $this->actingAs(User::factory()->create());

        foreach ($requisicoes as [$metodo, $url]) {
            $this->call($metodo, $url, self::dados())->assertForbidden()->assertDontSee('Show do A');
        }

        $this->assertDatabaseCount('eventos', 1);
        $this->assertEquals($evento->getAttributes(), $evento->fresh()->getAttributes());
    }

    public function test_formulario_nao_define_dono_nem_situacao(): void
    {
        $outro = User::factory()->organizador()->create();
        $extras = ['situacao' => 'publicado', 'organizador_id' => $outro->id];

        $this->actingAs($this->organizador)->post('/organizador/eventos', self::dados($extras));
        $evento = Evento::sole();
        $this->put("/organizador/eventos/{$evento->id}", self::dados($extras));

        $evento->refresh();
        $this->assertSame(Evento::RASCUNHO, $evento->situacao);
        $this->assertSame($this->organizador->id, $evento->organizador_id);
    }

    #[DataProvider('valoresRecusadosPeloBanco')]
    public function test_banco_recusa_valor_invalido(array $valor): void
    {
        $this->expectException(QueryException::class);

        Evento::factory()->create($valor);
    }

    public static function valoresRecusadosPeloBanco(): array
    {
        return [
            'lotação zero' => [['lotacao' => 0]],
            'preço zero' => [['preco_centavos' => 0]],
            'situação desconhecida' => [['situacao' => 'adiado']],
        ];
    }
}
