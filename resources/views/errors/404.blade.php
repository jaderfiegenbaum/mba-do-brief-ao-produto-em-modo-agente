@extends('layouts.app')

@section('titulo', 'Página não encontrada')

@section('conteudo')
    <h1>Página não encontrada</h1>
    <p>Confira o endereço ou volte para a <a href="{{ route('vitrine') }}">vitrine</a>.</p>
@endsection
