<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** El navegador no guarda las páginas: al volver «atrás» se cargan de nuevo con los datos actuales. */
class SinCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);
        $respuesta->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        $respuesta->headers->set('Pragma', 'no-cache');

        return $respuesta;
    }
}
