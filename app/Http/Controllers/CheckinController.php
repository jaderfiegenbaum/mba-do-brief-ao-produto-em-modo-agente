<?php

namespace App\Http\Controllers;

use App\Actions\FazerCheckin;
use App\Enums\ResultadoDoCheckin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CheckinController extends Controller
{
    public function conferir(Request $request, FazerCheckin $checkin, string $id): RedirectResponse
    {
        // O Laravel já tira os espaços das pontas. Campo vazio chega como nulo, e um campo
        // enviado como lista também não é um código.
        $codigo = $request->input('codigo');
        $codigo = is_string($codigo) ? strtoupper($codigo) : '';

        $resultado = $checkin->executar($request->user(), $id, $codigo);

        return redirect()->route('organizador.evento', $id)->with('checkin', [
            'codigo' => $codigo,
            'mensagem' => $resultado->value,
            'liberada' => $resultado === ResultadoDoCheckin::EntradaLiberada,
        ]);
    }
}
