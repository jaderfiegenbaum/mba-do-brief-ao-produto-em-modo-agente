<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * O Laravel recusa um endereço fora do UTF-8 antes de chegar à rota. Na API de parceiros,
 * os bytes inválidos são trocados por "?", que nenhum id tem. Assim o id só não é
 * encontrado, e a chave e o corpo são conferidos na ordem de sempre.
 */
class AceitaQualquerIdDeParceiro
{
    public function handle(Request $request, Closure $next): Response
    {
        // O is() do Laravel não reconhece endereço fora do UTF-8.
        if (str_starts_with($request->path(), 'api/partner/')
            && ! mb_check_encoding(rawurldecode($request->path()), 'UTF-8')) {
            $partes = array_map(
                fn (string $parte) => rawurlencode(mb_scrub(rawurldecode($parte), 'UTF-8')),
                explode('/', $request->path()),
            );

            // A cópia é necessária porque a requisição guarda o endereço já calculado.
            $request = $request->duplicate(
                server: ['REQUEST_URI' => '/'.implode('/', $partes)] + $request->server->all(),
            );
        }

        return $next($request);
    }
}
