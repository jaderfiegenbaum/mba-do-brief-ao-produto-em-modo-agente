@if ($evento->esgotado())
    <p><strong>Ingressos esgotados</strong></p>
@else
    <p>Vagas disponíveis: {{ $evento->vagasDisponiveis() }}</p>
    @guest
        <p><a href="{{ route('entrar') }}">Entre na sua conta</a> para comprar.</p>
    @elseif (auth()->user()->ehOrganizador())
        <p>Só contas de participante compram ingressos.</p>
    @else
        <form method="post" action="{{ route('comprar', $evento->id) }}">
            @csrf
            <label>Número do cartão (16 dígitos) <input name="cartao" required inputmode="numeric" autocomplete="off"></label>
            <button>Comprar ingresso</button>
        </form>
    @endguest
@endif
