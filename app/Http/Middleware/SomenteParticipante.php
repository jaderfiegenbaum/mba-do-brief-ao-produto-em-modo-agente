<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SomenteParticipante
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return redirect()->guest(route('entrar'));
        }

        abort_if($request->user()->ehOrganizador(), 403);

        return $next($request);
    }
}
