<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContasTest extends TestCase
{
    use RefreshDatabase;

    private const DADOS = ['name' => 'Ana', 'email' => 'Ana@Example.com', 'password' => 'senha-da-ana'];

    public function test_cadastra_sai_e_entra_de_novo(): void
    {
        $this->post('/cadastro', self::DADOS)->assertRedirect('/');
        $this->assertAuthenticated();

        $this->post('/sair')->assertRedirect('/');
        $this->assertGuest();

        $this->post('/entrar', ['email' => 'ana@example.com', 'password' => 'senha-da-ana'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_cadastro_nunca_cria_organizador(): void
    {
        $this->post('/cadastro', self::DADOS + ['perfil' => 'organizador']);

        $this->assertFalse(User::sole()->ehOrganizador());
        $this->get('/organizador')->assertForbidden();
    }

    #[DataProvider('cadastrosInvalidos')]
    public function test_rejeita_cadastro_invalido(array $mudanca, string $campo): void
    {
        $this->post('/cadastro', array_merge(self::DADOS, $mudanca))->assertSessionHasErrors($campo);

        $this->assertDatabaseCount('users', 0);
    }

    public static function cadastrosInvalidos(): array
    {
        return [
            'sem nome' => [['name' => ''], 'name'],
            'e-mail inválido' => [['email' => 'ana'], 'email'],
            'e-mail com espaço' => [['email' => 'ana @example.com'], 'email'],
            'e-mail com byte nulo' => [['email' => "an\0a@example.com"], 'email'],
            'e-mail fora do UTF-8' => [['email' => "jos\xE9@example.com"], 'email'],
            'e-mail com sinal Kelvin' => [['email' => "\u{212A}ate@example.com"], 'email'],
            'nome fora do UTF-8' => [['name' => "An\xFFa"], 'name'],
            'nome com byte nulo' => [['name' => "An\0a"], 'name'],
            'senha com byte nulo' => [['password' => "senha\0da-ana"], 'password'],
            'sem senha' => [['password' => ''], 'password'],
            'senha curta' => [['password' => '123'], 'password'],
            'senha com mais de 72 bytes' => [['password' => str_repeat('á', 40)], 'password'],
        ];
    }

    public function test_rejeita_email_repetido_mesmo_com_maiusculas(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->post('/cadastro', self::DADOS)->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_cadastro_simultaneo_com_o_mesmo_email_mostra_erro(): void
    {
        User::creating(fn (User $user) => DB::table('users')->insert([
            'name' => 'Outra', 'email' => $user->email, 'password' => 'x',
        ]));

        $this->post('/cadastro', self::DADOS)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_email_em_formato_de_lista_nao_quebra_as_paginas(): void
    {
        foreach (['/cadastro', '/entrar'] as $pagina) {
            $this->from($pagina)->followingRedirects()
                ->post($pagina, ['name' => ['x'], 'email' => ['x'], 'password' => 'senha-da-ana'])
                ->assertOk();
        }
    }

    public function test_rejeita_senha_errada(): void
    {
        User::factory()->create(['email' => 'ana@example.com']);

        $this->post('/entrar', ['email' => 'ana@example.com', 'password' => 'errada'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_area_de_organizador_so_abre_para_organizador(): void
    {
        $this->get('/organizador')->assertRedirect('/entrar');
        $this->actingAs(User::factory()->create())->get('/organizador')->assertForbidden();
        $this->actingAs(User::factory()->organizador()->create())->get('/organizador')->assertOk();
    }

    public function test_seed_pode_rodar_de_novo(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 3);
        $this->assertSame(2, User::where('perfil', User::ORGANIZADOR)->count());

        $this->post('/entrar', ['email' => 'organizador.a@catraca.test', 'password' => 'catraca123'])
            ->assertRedirect('/organizador');
    }
}
