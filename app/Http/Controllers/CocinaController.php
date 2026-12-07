<?php

namespace App\Http\Controllers;

use App\Models\Ingrediente;
use App\Models\Pedido;
use App\Models\Pizza;
use App\Services\PedidoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CocinaController extends Controller
{
    /** La cocina solo mueve: nuevo → en el horno → listo. */
    private const SIGUIENTE = ['nuevo' => 'en_horno', 'en_horno' => 'listo'];

    public function __construct(private PedidoService $pedidoService)
    {
    }

    public function index(): View
    {
        $pedidos = Pedido::with('cliente', 'detalles.pizza', 'detalles.tamano')->whereIn('estado', ['nuevo', 'en_horno', 'listo'])
            ->orderBy('fecha')->get()->groupBy('estado');

        return view('cocina.index', [
            'columnas' => ['nuevo' => $pedidos->get('nuevo', collect()), 'en_horno' => $pedidos->get('en_horno', collect()), 'listo' => $pedidos->get('listo', collect())],
            // solo lectura: la cocina ve qué se está acabando para avisar al cajero o al administrador
            'stockBajo' => Ingrediente::whereColumn('stock', '<=', 'stock_minimo')->orderBy('nombre')->get(),
            'agotadas' => Pizza::whereDate('agotada_el', today())->orderBy('nombre')->pluck('nombre'),
        ]);
    }

    public function avanzar(Pedido $pedido): RedirectResponse
    {
        $siguiente = self::SIGUIENTE[$pedido->estado] ?? null;
        if ($siguiente === null) {
            return back()->withErrors(['negocio' => 'Este pedido ya salió de cocina.']);
        }
        $this->pedidoService->cambiarEstado($pedido, $siguiente);

        return back()->with('ok', "Pedido #{$pedido->id_pedido}: " . Pedido::ESTADOS[$siguiente] . '.');
    }
}
