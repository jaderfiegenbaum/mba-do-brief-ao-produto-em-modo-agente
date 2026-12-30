<?php

namespace App\Gateway;

use App\Jobs\ReceberRespostaDoGateway;
use App\Models\Ingresso;
use SensitiveParameter;

/** Decide o resultado pelo final do cartão e agenda a resposta. */
class GatewaySimulado implements Gateway
{
    public function cobrar(Ingresso $ingresso, #[SensitiveParameter] string $cartao): void
    {
        $final = substr($cartao, -4);
        $aprovado = in_array($final, ['0001', '0003'], true);
        $lento = in_array($final, ['0003', '0004'], true);

        $atraso = $lento
            ? random_int(config('gateway.atraso_lento_minimo'), config('gateway.atraso_lento_maximo'))
            : config('gateway.atraso_rapido');

        ReceberRespostaDoGateway::dispatch($ingresso->id, $aprovado)->delay($atraso);
    }
}
