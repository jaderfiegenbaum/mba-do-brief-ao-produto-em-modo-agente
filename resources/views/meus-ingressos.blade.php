@extends('layouts.app')

@section('titulo', 'Meus ingressos')

@section('conteudo')
    <h1>Meus ingressos</h1>
    @forelse ($ingressos as $ingresso)
        <article>
            <h2>{{ $ingresso->evento->nome }}</h2>
            <ul>
                <li>Data: {{ $ingresso->evento->inicio->format('d/m/Y H:i') }}</li>
                <li>Status: {{ $ingresso->status->rotulo() }}</li>
                <li>Código: {{ $ingresso->codigo }}</li>
                <li>Valor pago: R$ {{ $ingresso->precoFormatado() }}</li>
            </ul>
        </article>
    @empty
        <p>Você ainda não comprou ingressos.</p>
    @endforelse
@endsection
