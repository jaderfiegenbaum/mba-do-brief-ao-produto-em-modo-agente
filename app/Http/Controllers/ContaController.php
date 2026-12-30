<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ContaController extends Controller
{
    public function formularioCadastro(): View
    {
        return view('contas.cadastro');
    }

    public function cadastrar(Request $request): RedirectResponse
    {
        $this->normalizarEmail($request);

        $dados = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ]);

        Auth::login(User::create($dados));
        $request->session()->regenerate();

        return redirect('/');
    }

    public function formularioEntrar(): View
    {
        return view('contas.entrar');
    }

    public function entrar(Request $request): RedirectResponse
    {
        $this->normalizarEmail($request);

        $credenciais = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credenciais)) {
            throw ValidationException::withMessages(['email' => 'E-mail ou senha incorretos.']);
        }

        $request->session()->regenerate();

        return redirect()->intended($request->user()->ehOrganizador() ? route('organizador') : '/');
    }

    public function sair(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function normalizarEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }
    }
}
