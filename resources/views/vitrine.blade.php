@extends('layouts.app')

@section('conteudo')
    <h1>Eventos</h1>
    @forelse ($eventos as $evento)
        <article>
            <h2><a href="{{ route('evento', $evento->id) }}">{{ $evento->nome }}</a></h2>
            <p>{{ $evento->inicio->format('d/m/Y H:i') }}, {{ $evento->local }}</p>
            <p>R$ {{ $evento->precoFormatado() }}</p>
        </article>
    @empty
        <p>Nenhum evento à venda no momento.</p>
    @endforelse
@endsection
