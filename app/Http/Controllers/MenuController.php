<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Pedido;
use App\Services\CajaService;
use App\Services\PedidoService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/** Parte pública: el cliente ve el menú, pide en línea para recoger y sigue el estado de su pedido. */
class MenuController extends Controller
{
    public function __construct(private PedidoService $pedidoService, private CajaService $cajaService)
    {
    }

    public function index(StockService $stock): View
    {
        $categorias = Categoria::with(['pizzas' => fn ($q) => $q->where('activa', true)->orderBy('nombre')->with('ingredientes', 'tamanos.masa')])
            ->orderBy('id_categoria')->get();
        $categorias->each(fn ($c) => $c->pizzas->each(fn ($p) => $p->disponible = $stock->disponibilidad($p)));

        return view('publico.menu', ['categorias' => $categorias, 'abierto' => $this->cajaService->negocioAbierto()]);
    }

    public function pedir(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100', 'telefono' => 'required|string|max:20',
            'items' => 'required|array', 'items.*' => 'array', 'items.*.*' => 'integer|min:0|max:20',
        ], [], ['items' => 'pizzas', 'items.*.*' => 'cantidad', 'telefono' => 'teléfono']);
        $pedido = $this->pedidoService->registrarWeb($datos);

        return redirect()->to(URL::signedRoute('seguimiento', $pedido))
            ->with('ok', "¡Recibimos tu pedido #{$pedido->id_pedido}! La pizzería lo confirmará en unos minutos.");
    }

    /** Enlace firmado: solo quien hizo el pedido tiene este enlace (no hace falta escribir el teléfono). */
    public function seguimiento(Pedido $pedido): View
    {
        $pedido->load('cliente', 'detalles.pizza', 'detalles.tamano', 'pagos');

        return view('publico.estado', ['pedido' => $pedido]);
    }

    /**
     * Verifica número + teléfono y REDIRIGE al seguimiento (patrón POST → redirección → GET):
     * así la recarga automática, F5 y la flecha «atrás» funcionan sin error.
     */
    public function consultar(Request $request): RedirectResponse
    {
        $datos = $request->validate(['numero' => 'required|integer|min:1', 'telefono' => 'required|string|max:20'],
            [], ['numero' => 'número de pedido', 'telefono' => 'teléfono']);

        $pedido = Pedido::with('cliente')->find($datos['numero']);
        $coincide = $pedido && $pedido->cliente->telefono
            && preg_replace('/\D/', '', $pedido->cliente->telefono) === preg_replace('/\D/', '', $datos['telefono']);

        if (! $coincide) {
            return redirect()->to(route('menu') . '#consulta')->withInput()
                ->withErrors(['consulta' => "No encontramos el pedido #{$datos['numero']} con ese teléfono. Revisa el número de tu nota y el teléfono que diste."]);
        }

        return redirect()->to(URL::signedRoute('seguimiento', $pedido));
    }
}
