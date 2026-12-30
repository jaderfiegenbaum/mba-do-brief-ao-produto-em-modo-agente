<?php

namespace App\Actions;

use App\Enums\ResultadoDoCheckin;
use App\Enums\StatusIngresso;
use App\Models\Evento;
use App\Models\Ingresso;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Confere um código na entrada do evento e registra quem entrou. */
class FazerCheckin
{
    public function executar(User $organizador, string $eventoId, string $codigo): ResultadoDoCheckin
    {
        return DB::transaction(function () use ($organizador, $eventoId, $codigo) {
            // Primeiro o evento e depois o ingresso, como em todo lugar que muda ingresso.
            // O mesmo código enviado de novo, ou um cancelamento, espera esta conferência terminar.
            $evento = $organizador->eventos()->lockForUpdate()->findOrFail($eventoId);
            $ingresso = $evento->ingressos()->where('codigo', $codigo)->lockForUpdate()->first();

            $resultado = $this->conferir($evento, $ingresso);

            if ($resultado === ResultadoDoCheckin::EntradaLiberada) {
                $ingresso->utilizado_em = now();
                $ingresso->save();
            }

            return $resultado;
        });
    }

    /** A ordem importa: vale a primeira situação verdadeira. */
    private function conferir(Evento $evento, ?Ingresso $ingresso): ResultadoDoCheckin
    {
        return match (true) {
            $ingresso === null => ResultadoDoCheckin::IngressoInvalido,
            $evento->cancelado() => ResultadoDoCheckin::EventoCancelado,
            $ingresso->status !== StatusIngresso::Confirmado => ResultadoDoCheckin::NaoConfirmado,
            $ingresso->utilizado_em !== null => ResultadoDoCheckin::JaUtilizado,
            default => ResultadoDoCheckin::EntradaLiberada,
        };
    }
}
