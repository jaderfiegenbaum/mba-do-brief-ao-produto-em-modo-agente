<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use Illuminate\Http\JsonResponse;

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
}
