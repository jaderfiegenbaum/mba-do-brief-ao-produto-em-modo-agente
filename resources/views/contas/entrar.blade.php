@extends('layouts.app')

@section('titulo', 'Entrar')

@section('conteudo')
    <h1>Entrar</h1>
    <form method="post" action="{{ route('entrar') }}">
        @csrf
        <label>E-mail <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
        <label>Senha <input type="password" name="password" required autocomplete="current-password"></label>
        <button>Entrar</button>
    </form>
@endsection
