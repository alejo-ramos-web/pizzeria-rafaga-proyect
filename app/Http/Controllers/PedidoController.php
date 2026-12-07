<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegistrarPedidoRequest;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Pizza;
use App\Services\CajaService;
use App\Services\PedidoService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Solo recibe la petición, llama al servicio y redirige (principio de responsabilidad única). */
class PedidoController extends Controller
{
    public function __construct(private PedidoService $pedidoService, private CajaService $cajaService)
    {
    }

    /** Un solo módulo con dos cuadros: pedidos de mostrador y pedidos web (los por confirmar primero). */
    public function index(Request $request): View
    {
        $fecha = $request->date('fecha') ?? now();
        $filtro = fn () => Pedido::with('cliente', 'pagos', 'empleado', 'detalles.pizza', 'detalles.tamano')
            ->whereDate('fecha', $fecha->toDateString())
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->when($request->filled('buscar'), fn ($q) => $q->where(fn ($w) => $w->where('id_pedido', $request->buscar)
                ->orWhere('nombre_referencia', 'like', '%' . $request->buscar . '%')
                ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', '%' . $request->buscar . '%'))));

        $mostrador = $filtro()->where('origen', 'mostrador')->orderByDesc('fecha')->paginate(12, ['*'], 'pagina')->withQueryString();
        $web = $filtro()->where('origen', 'web')->orderByRaw("CASE WHEN estado = 'por_confirmar' THEN 0 ELSE 1 END")->orderByDesc('fecha')->get();

        return view('pedidos.index', ['mostrador' => $mostrador, 'web' => $web, 'fecha' => $fecha]);
    }

    public function create(Request $request, StockService $stock): View
    {
        $pizzas = Pizza::with('categoria', 'ingredientes', 'tamanos.masa')->where('activa', true)
            ->orderBy('id_categoria')->orderBy('nombre')->get()
            ->each(fn ($p) => $p->disponible = $stock->disponibilidad($p));

        return view('pedidos.create', [
            'pizzas' => $pizzas,
            // clientes registrados para el buscador (con sus puntos)
            'clientesJs' => Cliente::conPuntos()->where('nombre', '!=', Cliente::MOSTRADOR)->orderBy('nombre')->get()
                ->map(fn ($c) => ['id' => $c->id_cliente, 'nombre' => $c->nombre, 'telefono' => $c->telefono, 'puntos' => $c->puntos()])->values(),
            'mostrador' => Cliente::where('nombre', Cliente::MOSTRADOR)->value('id_cliente'),
            'caja' => $this->cajaService->abiertaDe($request->user()),
        ]);
    }

    public function store(RegistrarPedidoRequest $request): RedirectResponse
    {
        $caja = $this->cajaService->cajaAbierta($request->user());
        $pedido = $this->pedidoService->registrar($request->validated(), $request->user(), $caja);

        $cobro = $pedido->ultimoCobro;
        $mensaje = "Pedido #{$pedido->id_pedido} registrado.";
        if ($cobro->cambio > 0) {
            $mensaje .= ' Entregar cambio: Bs ' . number_format($cobro->cambio, 2) . '.';
        }
        if ($cobro->saldo > 0) {
            $mensaje .= ' Queda saldo pendiente: Bs ' . number_format($cobro->saldo, 2) . '.';
        }
        $redirect = redirect()->route('pedidos.nota', $pedido)->with('ok', $mensaje);
        if ($cobro->cambioInsuficiente) {
            $redirect->with('aviso', 'Ojo: el cambio es mayor que el efectivo que había en caja.');
        }

        return $redirect;
    }

    public function nota(Pedido $pedido): View
    {
        $pedido->load('cliente', 'empleado', 'detalles.pizza', 'detalles.tamano', 'pagos');

        return view('pedidos.nota', compact('pedido'));
    }

    public function anular(Request $request, Pedido $pedido): RedirectResponse
    {
        $request->validate(['motivo' => 'required|string|max:255'], [], ['motivo' => 'motivo']);
        $web = $pedido->estado === 'por_confirmar';
        $habiaPagos = $pedido->load('pagos')->pagado() > 0;
        $this->pedidoService->anular($pedido, $request->motivo, $this->cajaService->abiertaDe($request->user()));

        $msg = $web ? "Pedido web #{$pedido->id_pedido} rechazado."
            : "Pedido #{$pedido->id_pedido} anulado. Se repuso el stock" . ($habiaPagos ? ' y se registró la devolución del dinero.' : '.');

        return back()->with('ok', $msg);
    }

    public function entregar(Pedido $pedido): RedirectResponse
    {
        $this->pedidoService->cambiarEstado($pedido, 'entregado');

        return back()->with('ok', "Pedido #{$pedido->id_pedido} entregado.");
    }
}
