<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SomenteParceiro
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! hash_equals(config('parceiros.chave'), $request->header('X-Api-Key') ?? '')) {
            return response()->json(['error' => 'unauthorized'], 401);
        }

        return $next($request);
    }
}
