<?php

/*
 * Um processo dos testes simultâneos de cancelamento e de check-in, com conexão própria.
 * Avisa que está pronto e executa cada linha recebida: a operação, o id e a espera em ms.
 */

use App\Actions\CancelarEvento;
use App\Actions\ComprarIngresso;
use App\Actions\FazerCheckin;
use App\Exceptions\EventoIndisponivel;
use App\Jobs\ReceberRespostaDoGateway;
use App\Models\Evento;
use App\Models\Ingresso;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function comprar(string $eventoId): string
{
    try {
        app(ComprarIngresso::class)->executar($eventoId, '4000000000000001', 'comprador@catraca.test');

        return 'comprou';
    } catch (EventoIndisponivel) {
        return 'fora de venda';
    }
}

function responder(string $ingressoId): string
{
    ReceberRespostaDoGateway::dispatchSync($ingressoId, true);

    return 'respondeu';
}

function cancelar(string $eventoId): string
{
    $organizador = Evento::findOrFail($eventoId)->organizador;

    return app(CancelarEvento::class)->executar($organizador, $eventoId)->wasChanged() ? 'cancelou' : 'já cancelado';
}

function conferir(string $ingressoId): string
{
    $ingresso = Ingresso::findOrFail($ingressoId);

    return app(FazerCheckin::class)
        ->executar($ingresso->evento->organizador, $ingresso->evento_id, $ingresso->codigo)
        ->value;
}

DB::connection()->getPdo();
echo "pronto\n";

while ($linha = fgets(STDIN)) {
    [$operacao, $id, $espera] = explode(' ', trim($linha));
    usleep((int) $espera * 1000);

    try {
        echo $operacao($id)."\n";
    } catch (Throwable $erro) {
        echo 'erro: '.str_replace("\n", ' ', $erro->getMessage())."\n";
    }
}
