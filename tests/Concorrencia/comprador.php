<?php

/*
 * Um comprador do teste de compras simultâneas, com processo e conexão próprios.
 * Avisa que está pronto e, para cada id de evento recebido, tenta uma compra.
 */

use App\Actions\ComprarIngresso;
use App\Exceptions\IngressosEsgotados;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$comprar = $app->make(ComprarIngresso::class);
DB::connection()->getPdo();
echo "pronto\n";

while ($eventoId = fgets(STDIN)) {
    try {
        $comprar->executar(trim($eventoId), '4000000000000001', 'comprador@catraca.test');
        echo "comprou\n";
    } catch (IngressosEsgotados) {
        echo "esgotado\n";
    } catch (Throwable $erro) {
        echo 'erro: '.str_replace("\n", ' ', $erro->getMessage())."\n";
    }
}
