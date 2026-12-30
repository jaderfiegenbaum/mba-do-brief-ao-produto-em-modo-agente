<?php

namespace App\Jobs;

use App\Enums\StatusIngresso;
use App\Models\Evento;
use App\Models\Ingresso;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\DB;

#[Tries(5)]
#[Backoff(1)]
class ReceberRespostaDoGateway implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $ingressoId, public bool $aprovado) {}

    public function handle(): void
    {
        DB::transaction(function () {
            $eventoId = Ingresso::whereKey($this->ingressoId)->value('evento_id');

            // Primeiro o evento e depois o ingresso, como em todo lugar que muda ingresso.
            Evento::whereKey($eventoId)->lockForUpdate()->first();
            $ingresso = Ingresso::whereKey($this->ingressoId)->lockForUpdate()->first();

            // Resposta repetida, ou que chegou depois do cancelamento, não muda nada.
            if ($ingresso?->status !== StatusIngresso::Pendente) {
                return;
            }

            $ingresso->status = $this->aprovado ? StatusIngresso::Confirmado : StatusIngresso::Recusado;
            $ingresso->save();
        });
    }
}
