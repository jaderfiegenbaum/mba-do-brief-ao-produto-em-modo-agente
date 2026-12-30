<?php

namespace App\Http\Controllers;

use App\Models\User;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        $this->normalizar($request);

        $dados = $request->validate([
            'name' => ['required', 'string', 'max:255', 'not_regex:/\x00/'],
            'email' => ['required', 'string', 'bail', 'email:filter', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'not_regex:/\x00/', $this->cabeNoBcrypt(...)],
        ]);

        try {
            $user = DB::transaction(fn () => User::create($dados));
        } catch (UniqueConstraintViolationException) {
            // Dois envios ao mesmo tempo passam pela validação, e o banco barra o segundo.
            throw ValidationException::withMessages(['email' => 'Este e-mail já está em uso.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/');
    }

    public function formularioEntrar(): View
    {
        return view('contas.entrar');
    }

    public function entrar(Request $request): RedirectResponse
    {
        $this->normalizar($request);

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

    /** Descarta valores que não são texto e deixa o e-mail em minúsculas. */
    private function normalizar(Request $request): void
    {
        foreach (['name', 'email'] as $campo) {
            if (! is_string($request->input($campo))) {
                $request->merge([$campo => null]);
            }
        }

        $request->merge(['email' => Str::lower($request->input('email') ?? '')]);
    }

    /** O bcrypt ignora o que passa de 72 bytes, e letras acentuadas ocupam mais de um. */
    private function cabeNoBcrypt(string $campo, mixed $valor, Closure $falhar): void
    {
        if (is_string($valor) && strlen($valor) > 72) {
            $falhar('A senha é longa demais.');
        }
    }
}
