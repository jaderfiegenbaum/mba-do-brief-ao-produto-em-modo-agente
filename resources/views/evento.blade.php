@extends('layouts.app')

@section('titulo', $evento->nome)

@section('conteudo')
    <h1>{{ $evento->nome }}</h1>
    <p>{{ $evento->inicio->format('d/m/Y H:i') }}, {{ $evento->local }}</p>
    <p>R$ {{ $evento->precoFormatado() }}</p>
    @include('compra')
@endsection
