<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Barra campos com byte nulo ou fora do UTF-8. O PostgreSQL não guarda esses
 * valores, e tentar convertê-los pode gravar algo diferente do que foi enviado.
 */
class RecusaTextoInvalido
{
    public function handle(Request $request, Closure $next): Response
    {
        $invalidos = [];

        foreach ($request->all() as $campo => $valor) {
            if (! $this->valido($valor)) {
                $invalidos[$campo] = 'Há um caractere inválido em um dos campos.';
            }
        }

        if ($invalidos) {
            // Sem os valores inválidos, o formulário pode ser exibido de novo.
            $request->merge(array_fill_keys(array_keys($invalidos), null));

            throw ValidationException::withMessages($invalidos);
        }

        return $next($request);
    }

    private function valido(mixed $valor): bool
    {
        if (is_array($valor)) {
            return array_all($valor, fn (mixed $item) => $this->valido($item));
        }

        return ! is_string($valor) || (mb_check_encoding($valor, 'UTF-8') && ! str_contains($valor, "\0"));
    }
}
