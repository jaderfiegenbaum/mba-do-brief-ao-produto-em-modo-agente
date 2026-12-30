@extends('layouts.app')

@section('titulo', $evento->nome)

@section('conteudo')
    <h1>{{ $evento->nome }}</h1>
    @include('organizador.evento.dados')
    @include('organizador.evento.painel')
    @include('organizador.evento.publicacao')
    @include('organizador.evento.checkin')
    @include('organizador.evento.edicao')
    @include('organizador.evento.cancelamento')
@endsection
