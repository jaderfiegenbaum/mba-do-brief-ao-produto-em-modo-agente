<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Eventos') | Catraca</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 56rem; margin: 0 auto; padding: 1rem; line-height: 1.5; }
        nav { display: flex; gap: 1rem; align-items: center; border-bottom: 1px solid #ccc; padding-bottom: 1rem; }
        nav form { margin: 0; }
        label { display: block; margin: .75rem 0; }
        input { display: block; padding: .4rem; min-width: 18rem; }
        input[type=checkbox] { display: inline; min-width: 0; }
        .erros { color: #a00; }
        .aviso { color: #060; }
    </style>
</head>
<body>
    <nav>
        <a href="{{ route('vitrine') }}"><strong>Catraca</strong></a>
        @auth
            @if (auth()->user()->ehOrganizador())
                <a href="{{ route('organizador') }}">Área do organizador</a>
            @else
                <a href="{{ route('meus-ingressos') }}">Meus ingressos</a>
            @endif
            <span>{{ auth()->user()->name }}</span>
            <form method="post" action="{{ route('sair') }}">@csrf<button>Sair</button></form>
        @else
            <a href="{{ route('entrar') }}">Entrar</a>
            <a href="{{ route('cadastro') }}">Criar conta</a>
        @endauth
    </nav>

    <main>
        @if (session('aviso'))
            <p class="aviso" role="status">{{ session('aviso') }}</p>
        @endif
        @if ($errors->any())
            <ul class="erros" role="alert">
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        @endif

        @yield('conteudo')
    </main>

    <script>
        // Um clique duplo compraria dois ingressos ou mostraria "já utilizado" em um código bom.
        const botoes = (form) => form.querySelectorAll('button');
        document.addEventListener('submit', (evento) => botoes(evento.target).forEach((botao) => botao.disabled = true));
        // Ao voltar pelo navegador, a página reaparece como estava e os botões precisam funcionar.
        window.addEventListener('pageshow', () => botoes(document).forEach((botao) => botao.disabled = false));
    </script>
</body>
</html>
