<?php

namespace App\Http\Controllers;

use App\Actions\CancelarEvento;
use App\Exceptions\EventoNaoPublicado;
use App\Models\Evento;
use App\Support\Dinheiro;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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
            'evento' => $request->user()->eventos()->comPainel()->findOrFail($id),
        ]);
    }

    public function editar(Request $request, string $id): RedirectResponse
    {
        $evento = DB::transaction(function () use ($request, $id) {
            $evento = $this->travar($request, $id, 'Evento cancelado não pode ser editado.');
            $dados = $this->validar($request);
            $ocupadas = $evento->vagasOcupadas();

            if ($dados['lotacao'] < $ocupadas) {
                throw ValidationException::withMessages([
                    'lotacao' => "A lotação não pode ser menor que as vagas já ocupadas ({$ocupadas}).",
                ]);
            }

            $evento->update($dados);

            return $evento;
        });

        return $this->paraGestao($evento, 'Evento atualizado.');
    }

    public function publicar(Request $request, string $id): RedirectResponse
    {
        return DB::transaction(function () use ($request, $id) {
            $evento = $this->travar($request, $id, 'Evento cancelado não pode ser publicado.');

            if ($evento->situacao === Evento::PUBLICADO) {
                return $this->paraGestao($evento, 'Este evento já estava publicado.');
            }

            $evento->situacao = Evento::PUBLICADO;
            $evento->save();

            return $this->paraGestao($evento, 'Evento publicado.');
        });
    }

    public function cancelar(Request $request, CancelarEvento $cancelamento, string $id): RedirectResponse
    {
        try {
            $evento = $cancelamento->executar($request->user(), $id);
        } catch (EventoNaoPublicado $erro) {
            throw ValidationException::withMessages(['evento' => $erro->getMessage()])
                ->redirectTo(route('organizador.evento', $id));
        }

        return $this->paraGestao($evento, $evento->wasChanged()
            ? 'O evento foi cancelado e os ingressos confirmados foram estornados.'
            : 'Este evento já estava cancelado.');
    }

    /**
     * Trava a linha até o fim da transação, para a situação não mudar entre a
     * conferência e a gravação. A compra e o cancelamento travam a mesma linha.
     */
    private function travar(Request $request, string $id, string $recusa): Evento
    {
        $evento = $request->user()->eventos()->lockForUpdate()->findOrFail($id);

        if ($evento->cancelado()) {
            throw ValidationException::withMessages(['evento' => $recusa])
                ->redirectTo(route('organizador.evento', $evento->id));
        }

        return $evento;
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
