<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use App\Support\Dinheiro;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class EventoController extends Controller
{
    private const PRECO_MAXIMO = 100_000_000;

    public function lista(Request $request): View
    {
        return view('organizador.inicio', [
            'eventos' => $request->user()->eventos()->orderBy('inicio')->orderBy('id')->get(),
        ]);
    }

    public function novo(): View
    {
        return view('organizador.evento.novo');
    }

    public function criar(Request $request): RedirectResponse
    {
        $evento = $request->user()->eventos()->create($this->validar($request));

        return $this->paraGestao($evento, 'Evento criado como rascunho.');
    }

    public function gestao(Request $request, string $id): View
    {
        return view('organizador.evento.gestao', [
            'evento' => $request->user()->eventos()->findOrFail($id),
        ]);
    }

    private function paraGestao(Evento $evento, string $aviso): RedirectResponse
    {
        return redirect()->route('organizador.evento', $evento->id)->with('aviso', $aviso);
    }

    /** Validação da criação e da edição. Devolve os dados prontos para gravar. */
    private function validar(Request $request): array
    {
        // Sem isso, um campo enviado como lista quebraria o formulário na volta.
        foreach (['nome', 'inicio', 'local', 'lotacao', 'preco'] as $campo) {
            if (! is_string($request->input($campo))) {
                $request->merge([$campo => null]);
            }
        }

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:150'],
            'inicio' => ['bail', 'required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'local' => ['required', 'string', 'max:150'],
            'lotacao' => ['bail', 'required', 'integer', 'between:1,100000'],
            'preco' => ['bail', 'required', $this->precoValido(...)],
        ]);

        return Arr::except($dados, 'preco') + ['preco_centavos' => Dinheiro::emCentavos($dados['preco'])];
    }

    private function precoValido(string $campo, string $valor, Closure $falhar): void
    {
        $centavos = Dinheiro::emCentavos($valor);

        if ($centavos === null) {
            $falhar('Informe um preço válido, como 100,00.');
        } elseif ($centavos < 1 || $centavos > self::PRECO_MAXIMO) {
            $falhar('O preço precisa ficar entre R$ 0,01 e R$ 1.000.000,00.');
        }
    }
}
