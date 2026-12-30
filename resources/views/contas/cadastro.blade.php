@extends('layouts.app')

@section('titulo', 'Criar conta')

@section('conteudo')
    <h1>Criar conta</h1>
    <form method="post" action="{{ route('cadastro') }}">
        @csrf
        <label>Nome <input name="name" value="{{ old('name') }}" required autocomplete="name"></label>
        <label>E-mail <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
        <label>Senha (mínimo de 8 caracteres) <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <button>Criar conta</button>
    </form>
@endsection
