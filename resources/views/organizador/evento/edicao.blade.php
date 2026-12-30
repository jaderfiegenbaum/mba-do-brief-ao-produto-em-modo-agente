@unless ($evento->cancelado())
    <h2>Editar evento</h2>
    <form method="post" action="{{ route('organizador.evento.editar', $evento->id) }}">
        @method('PUT')
        @include('organizador.evento.campos')
        <button>Salvar</button>
    </form>
@endunless
