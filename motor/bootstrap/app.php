<?php
use Src\Shared\Infrastructure\Http\Responses\ApiExceptionRenderer;
use Illuminate\Http\Request;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The hosting ends HTTPS at its proxy: trust its headers to get https links and the real client IP.
        $middleware->trustProxies(at: '*');

        // An API guest gets the 401 JSON error; a panel visitor goes to its login page.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/panel/login');
    })
       ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiExceptionRenderer::render($e);
            }
        });
    })->create();
