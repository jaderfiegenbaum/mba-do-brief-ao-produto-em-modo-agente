<?php

namespace App\Http\Controllers;

use App\Actions\ComprarIngresso;
use App\Exceptions\EventoIndisponivel;
use App\Exceptions\IngressosEsgotados;
use App\Rules\Cartao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class IngressoController extends Controller
{
    public function lista(Request $request): View
    {
        return view('meus-ingressos', [
            'ingressos' => $request->user()->ingressos()->with('evento')->latest()->get(),
        ]);
    }

    public function comprar(Request $request, ComprarIngresso $compra, string $id): RedirectResponse
    {
        ['cartao' => $cartao] = $request->validate(['cartao' => ['required', new Cartao]]);

        try {
            $compra->executar($id, $cartao, $request->user()->email, $request->user());
        } catch (EventoIndisponivel) {
            abort(404);
        } catch (IngressosEsgotados $erro) {
            throw ValidationException::withMessages(['evento' => $erro->getMessage()])
                ->redirectTo(route('evento', $id));
        }

        return redirect()->route('meus-ingressos')
            ->with('aviso', 'Compra recebida. Recarregue a página para ver a resposta do pagamento.');
    }
}
