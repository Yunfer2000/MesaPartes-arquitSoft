<?php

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
        $middleware->alias(['rol' => \App\Http\Middleware\VerificarRol::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        // Sprint 3: en la nube el HTTPS lo termina el proxy de la plataforma (Railway, Render...).
        // Con TRUSTED_PROXIES=* Laravel confía en sus cabeceras y genera enlaces https.
        if ($proxies = getenv('TRUSTED_PROXIES') ?: ($_SERVER['TRUSTED_PROXIES'] ?? null)) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // API REST v1: mensajes de error en español y con el código HTTP correcto
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Recurso no encontrado.'], 404);
            }
        });
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Falta el token de acceso o no es válido.'], 401);
            }
        });
    })->create();
