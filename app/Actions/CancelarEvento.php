<?php

namespace App\Actions;

use App\Enums\StatusIngresso;
use App\Exceptions\EventoNaoPublicado;
use App\Models\Evento;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Cancela o evento e, na mesma transação, muda o status dos ingressos dele. */
class CancelarEvento
{
    /**
     * Se o evento já estava cancelado, volta sem nenhuma mudança.
     *
     * @throws EventoNaoPublicado
     */
    public function executar(User $organizador, string $eventoId): Evento
    {
        return DB::transaction(function () use ($organizador, $eventoId) {
            // Compra, edição e resposta do gateway travam a mesma linha. Cada uma termina
            // antes do cancelamento ou só começa depois, já com o evento cancelado.
            $evento = $organizador->eventos()->lockForUpdate()->findOrFail($eventoId);

            if ($evento->cancelado()) {
                return $evento;
            }

            if ($evento->situacao !== Evento::PUBLICADO) {
                throw new EventoNaoPublicado;
            }

            $evento->situacao = Evento::CANCELADO;
            $evento->save();

            $this->mudarIngressos($evento, StatusIngresso::Confirmado, StatusIngresso::Estornado);
            $this->mudarIngressos($evento, StatusIngresso::Pendente, StatusIngresso::Cancelado);

            return $evento;
        });
    }

    private function mudarIngressos(Evento $evento, StatusIngresso $de, StatusIngresso $para): void
    {
        $evento->ingressos()->where('status', $de)->update(['status' => $para]);
    }
}
