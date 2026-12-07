<?php

use App\Exceptions\NegocioException;
use App\Http\Middleware\RolMiddleware;
use App\Http\Middleware\SinCache;
use App\Http\Middleware\UnaSolaVez;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['rol' => RolMiddleware::class, 'una.vez' => UnaSolaVez::class]);
        $middleware->appendToGroup('web', SinCache::class);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('inicio'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontReport(NegocioException::class);
        // Toda regla de negocio rota vuelve al formulario con el mensaje en español.
        $exceptions->render(function (NegocioException $e, Request $request) {
            return back()->withInput()->withErrors(['negocio' => $e->getMessage()]);
        });
        // Sesión vencida (419): en vez de la pantalla «Page Expired», vuelve al formulario
        // con lo que se había escrito y un aviso para reintentar.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() === 419 && ! $request->expectsJson()) {
                return back()->withInput($request->except(['password', '_token', '_unico']))
                    ->with('aviso', 'La página estuvo abierta mucho tiempo y la sesión se renovó. Revisa los datos y vuelve a intentarlo.');
            }
        });
    })->create();
