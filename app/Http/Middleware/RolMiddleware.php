<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Uso en rutas: ->middleware('rol:admin,cajero') */
class RolMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $empleado = $request->user();
        if (! $empleado || ! $empleado->activo || ! in_array($empleado->rol, $roles, true)) {
            abort(403, 'Tu rol no tiene acceso a esta sección.');
        }
        return $next($request);
    }
}
