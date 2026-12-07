<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Services\PedidoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Pedidos hechos desde la página: el cajero los confirma (se ven en el cuadro «Web» de Pedidos). */
class PedidoWebController extends Controller
{
    public function __construct(private PedidoService $pedidoService)
    {
    }

    public function confirmar(Request $request, Pedido $pedido): RedirectResponse
    {
        $this->pedidoService->confirmar($pedido, $request->user());

        return back()->with('ok', "Pedido web #{$pedido->id_pedido} confirmado: ya está en cocina. Se cobra al recoger.");
    }

    public function noRecogido(Pedido $pedido): RedirectResponse
    {
        $this->pedidoService->noRecogido($pedido);

        return back()->with('ok', "Pedido web #{$pedido->id_pedido} marcado como «No lo recogieron». No se devolvió stock: la pizza ya estaba hecha.");
    }

    /** Para el aviso del menú lateral (se consulta cada 20 segundos). */
    public function contador(): JsonResponse
    {
        return response()->json(['pendientes' => Pedido::where('estado', 'por_confirmar')->count()]);
    }
}
