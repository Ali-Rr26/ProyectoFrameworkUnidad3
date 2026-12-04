<?php

use App\Exceptions\ApiExceptionRenderer;
use App\Http\Middleware\ResolveEmpresa;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Sesión por cookie + CSRF para la SPA (Sanctum).
        $middleware->statefulApi();

        // Único middleware propio aprobado (reglas/05-middleware.md).
        $middleware->alias(['empresa' => ResolveEmpresa::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Contrato de error único `{message, code, errors?}` (reglas/04).
        $exceptions->render(new ApiExceptionRenderer);
    })->create();
