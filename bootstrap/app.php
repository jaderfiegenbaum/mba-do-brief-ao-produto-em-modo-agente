<?php

use App\Http\Middleware\AceitaQualquerIdDeParceiro;
use App\Http\Middleware\RecusaTextoInvalido;
use App\Http\Middleware\SomenteOrganizador;
use App\Http\Middleware\SomenteParceiro;
use App\Http\Middleware\SomenteParticipante;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'organizador' => SomenteOrganizador::class,
            'parceiro' => SomenteParceiro::class,
            'participante' => SomenteParticipante::class,
        ]);
        $middleware->prepend(AceitaQualquerIdDeParceiro::class);
        $middleware->web(append: [RecusaTextoInvalido::class]);
        $middleware->redirectGuestsTo('/entrar');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // O número do cartão não vai para a sessão quando um formulário volta com erro.
        $exceptions->dontFlash('cartao');
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // O Laravel recusa corpo grande demais antes da rota, então a chave é conferida aqui.
        $exceptions->render(fn (PostTooLargeException $erro, Request $request) => $request->is('api/partner/*')
            ? app(SomenteParceiro::class)->handle(
                $request,
                fn () => response()->json(['error' => 'invalid_request'], 422),
            )
            : null);
    })->create();
