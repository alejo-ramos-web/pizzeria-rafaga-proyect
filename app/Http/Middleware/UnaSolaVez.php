<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Evita registrar dos veces la misma operación (doble clic o flecha «atrás» + reenviar).
 * Cada formulario lleva un código único (_unico); si ese código ya se usó, no se procesa de nuevo.
 */
class UnaSolaVez
{
    public function handle(Request $request, Closure $next): Response
    {
        $codigo = (string) $request->input('_unico', '');
        if ($codigo !== '') {
            $usados = $request->session()->get('unicos', []);
            if (in_array($codigo, $usados, true)) {
                $msg = 'Esta operación ya se había registrado: no se repitió, para evitar duplicados.';

                return $request->expectsJson()
                    ? response()->json(['message' => $msg], 409)
                    : back()->with('aviso', $msg);
            }
            $request->session()->put('unicos', array_slice([...$usados, $codigo], -100));
        }

        return $next($request);
    }
}
