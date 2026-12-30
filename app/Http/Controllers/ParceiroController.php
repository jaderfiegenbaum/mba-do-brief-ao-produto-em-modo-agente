<?php

namespace App\Http\Controllers;

use App\Actions\ComprarIngresso;
use App\Exceptions\EventoIndisponivel;
use App\Exceptions\IngressosEsgotados;
use App\Models\Evento;
use App\Models\Ingresso;
use App\Rules\Cartao;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParceiroController extends Controller
{
    public function eventos(): JsonResponse
    {
        $eventos = Evento::aVenda()->comVagas()->orderBy('inicio')->orderBy('id')->get();

        return response()->json($eventos->map(fn (Evento $evento) => [
            'id' => $evento->id,
            'name' => $evento->nome,
            'startsAt' => $evento->inicio->toIso8601String(),
            'priceCents' => $evento->preco_centavos,
            'availableSeats' => $evento->vagasDisponiveis(),
        ]));
    }

    public function comprar(Request $request, ComprarIngresso $compra, string $eventId = ''): JsonResponse
    {
        // Só o corpo em JSON conta. O input() também aceitaria formulário e parâmetros da URL.
        $dados = $request->json()->all();

        // Em minúsculas antes de validar, como no cadastro.
        if (is_string($dados['buyerEmail'] ?? null)) {
            $dados['buyerEmail'] = strtolower($dados['buyerEmail']);
        }

        $validacao = validator($dados, [
            'buyerEmail' => ['bail', 'required', 'string', 'email:filter', 'max:255'],
            'cardNumber' => ['required', new Cartao],
        ]);

        if ($validacao->fails()) {
            return $this->erro('invalid_request', 422);
        }

        if ($this->temByteNulo($eventId)) {
            return $this->erro('event_not_available', 404);
        }

        try {
            $ingresso = $compra->executar($eventId, $dados['cardNumber'], $dados['buyerEmail']);
        } catch (EventoIndisponivel) {
            return $this->erro('event_not_available', 404);
        } catch (IngressosEsgotados) {
            return $this->erro('sold_out', 409);
        }

        return response()->json([
            'ticketId' => $ingresso->id,
            'code' => $ingresso->codigo,
            'status' => $ingresso->status->value,
        ], 202);
    }

    public function ingresso(string $ticketId = ''): JsonResponse
    {
        $ingresso = $this->temByteNulo($ticketId) ? null : Ingresso::find($ticketId);

        if (! $ingresso) {
            return $this->erro('ticket_not_found', 404);
        }

        return response()->json([
            'ticketId' => $ingresso->id,
            'code' => $ingresso->codigo,
            'eventId' => $ingresso->evento_id,
            'status' => $ingresso->status->value,
            'checkedIn' => $ingresso->utilizado_em !== null,
        ]);
    }

    /** O PostgreSQL corta o texto no byte nulo e acharia o registro de outro id. */
    private function temByteNulo(string $id): bool
    {
        return str_contains($id, "\0");
    }

    private function erro(string $erro, int $status): JsonResponse
    {
        return response()->json(['error' => $erro], $status);
    }
}
