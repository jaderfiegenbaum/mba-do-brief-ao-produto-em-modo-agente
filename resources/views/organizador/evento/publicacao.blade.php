@if ($evento->situacao === \App\Models\Evento::RASCUNHO)
    <form method="post" action="{{ route('organizador.evento.publicar', $evento->id) }}">
        @csrf
        <button>Publicar</button>
    </form>
@endif
