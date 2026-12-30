@extends('layouts.app')

@section('titulo', 'Área do organizador')

@section('conteudo')
    <h1>Área do organizador</h1>
    <p><a href="{{ route('organizador.evento.novo') }}">Criar evento</a></p>

    @if ($eventos->isEmpty())
        <p>Você ainda não tem eventos.</p>
    @else
        <ul>
            @foreach ($eventos as $evento)
                <li>
                    <a href="{{ route('organizador.evento', $evento->id) }}">{{ $evento->nome }}</a>,
                    {{ $evento->inicio->format('d/m/Y H:i') }} ({{ $evento->situacao }})
                </li>
            @endforeach
        </ul>
    @endif
@endsection
