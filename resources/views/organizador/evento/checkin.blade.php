@php($checkin = session('checkin'))
@if ($evento->situacao === \App\Models\Evento::PUBLICADO)
    <h2>Check-in</h2>
@endif
@if ($checkin)
    <p class="{{ $checkin['liberada'] ? 'aviso' : 'erros' }}" role="status">
        Código {{ $checkin['codigo'] ?: 'vazio' }}: <strong>{{ $checkin['mensagem'] }}</strong>
    </p>
@endif
@if ($evento->situacao === \App\Models\Evento::PUBLICADO)
    <form method="post" action="{{ route('organizador.evento.checkin', $evento->id) }}">
        @csrf
        <label>Código do ingresso <input name="codigo" required autocomplete="off" @if ($checkin) autofocus @endif></label>
        <button>Conferir</button>
    </form>
@endif
