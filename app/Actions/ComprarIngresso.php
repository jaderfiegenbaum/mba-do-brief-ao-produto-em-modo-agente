<?php

namespace App\Actions;

use App\Exceptions\EventoIndisponivel;
use App\Exceptions\IngressosEsgotados;
use App\Gateway\Gateway;
use App\Models\Evento;
use App\Models\Ingresso;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

/** Única forma de comprar um ingresso, para qualquer canal de venda. */
class ComprarIngresso
{
    public function __construct(private Gateway $gateway) {}

    /**
     * @throws EventoIndisponivel
     * @throws IngressosEsgotados
     */
    public function executar(
        string $eventoId,
        #[SensitiveParameter] string $cartao,
        string $email,
        ?User $participante = null,
    ): Ingresso {
        return DB::transaction(function () use ($eventoId, $cartao, $email, $participante) {
            // A trava faz as compras do mesmo evento passarem uma de cada vez. A contagem
            // das vagas vem depois dela, para já enxergar o ingresso da compra anterior.
            $evento = Evento::aVenda()->lockForUpdate()->find($eventoId) ?? throw new EventoIndisponivel;

            if ($evento->esgotado()) {
                throw new IngressosEsgotados;
            }

            $ingresso = $evento->ingressos()->create([
                'comprador_id' => $participante?->id,
                'comprador_email' => $email,
                'preco_centavos' => $evento->preco_centavos,
            ]);

            $this->gateway->cobrar($ingresso, $cartao);

            return $ingresso;
        });
    }
}
