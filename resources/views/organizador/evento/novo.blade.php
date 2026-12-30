@extends('layouts.app')

@section('titulo', 'Criar evento')

@section('conteudo')
    <h1>Criar evento</h1>
    <form method="post" action="{{ route('organizador.evento.criar') }}">
        @include('organizador.evento.campos', ['evento' => null])
        <button>Criar evento</button>
    </form>
@endsection
