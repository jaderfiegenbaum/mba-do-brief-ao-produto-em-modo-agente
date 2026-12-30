<?php

/*
 * Um comprador do teste de compras simultâneas, com processo e conexão próprios.
 * Avisa que está pronto e, para cada id de evento recebido, tenta uma compra.
 * Com o argumento "api", a compra passa pela rota dos parceiros.
 */

use App\Actions\ComprarIngresso;
use App\Exceptions\IngressosEsgotados;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Http\Kernel as KernelHttp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$comprarPelaApi = function (string $eventoId) use ($app): void {
    $requisicao = Request::create(
        "/api/partner/events/{$eventoId}/purchases",
        'POST',
        server: ['HTTP_X_API_KEY' => config('parceiros.chave'), 'CONTENT_TYPE' => 'application/json'],
        content: '{"buyerEmail":"comprador@catraca.test","cardNumber":"4000000000000001"}',
    );
    $resposta = $app->make(KernelHttp::class)->handle($requisicao);

    match ([$resposta->getStatusCode(), $resposta->getData(true)['error'] ?? null]) {
        [202, null] => null,
        [409, 'sold_out'] => throw new IngressosEsgotados,
        default => throw new RuntimeException($resposta->getContent()),
    };
};

$comprarDireto = fn (string $eventoId) => $app->make(ComprarIngresso::class)
    ->executar($eventoId, '4000000000000001', 'comprador@catraca.test');

$comprar = ($argv[1] ?? null) === 'api' ? $comprarPelaApi : $comprarDireto;
DB::connection()->getPdo();
echo "pronto\n";

while ($eventoId = fgets(STDIN)) {
    try {
        $comprar(trim($eventoId));
        echo "comprou\n";
    } catch (IngressosEsgotados) {
        echo "esgotado\n";
    } catch (Throwable $erro) {
        echo 'erro: '.str_replace("\n", ' ', $erro->getMessage())."\n";
    }
}
