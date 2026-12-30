@if ($evento->cancelado())
    <p><strong>Evento cancelado</strong></p>
@elseif ($evento->situacao === \App\Models\Evento::PUBLICADO)
    <h2>Cancelar evento</h2>
    <p>O cancelamento não tem volta. O evento sai da vitrine, os ingressos confirmados são estornados e os pendentes são cancelados.</p>
    <form method="post" action="{{ route('organizador.evento.cancelar', $evento->id) }}">
        @csrf
        <label><input type="checkbox" required> Entendi e quero cancelar este evento</label>
        <button>Cancelar evento</button>
    </form>
@endif
