<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Services\CajaService;
use App\Services\PagoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Cobrar el saldo de un pedido (QR + efectivo, con cambio). Los pedidos web se pagan aquí al recoger. */
class PagoController extends Controller
{
    public function __construct(private PagoService $pagoService, private CajaService $cajaService)
    {
    }

    public function create(Request $request, Pedido $pedido): View|RedirectResponse
    {
        $pedido->load('cliente', 'detalles.pizza', 'pagos');
        if ($pedido->estado === 'por_confirmar') {
            return redirect()->route('pedidos.nota', $pedido)->withErrors(['negocio' => 'Primero confirma el pedido web.']);
        }
        if ($pedido->estado === 'anulado' || $pedido->saldo() <= 0) {
            return redirect()->route('pedidos.nota', $pedido)->with('ok', 'Este pedido no tiene saldo por cobrar.');
        }

        return view('pagos.create', ['pedido' => $pedido, 'caja' => $this->cajaService->abiertaDe($request->user())]);
    }

    public function store(Request $request, Pedido $pedido): RedirectResponse
    {
        $request->validate(['pagos.qr' => 'nullable|numeric|min:0',
            'pagos.efectivo_recibido' => 'nullable|numeric|min:0'], [],
            ['pagos.qr' => 'monto QR', 'pagos.efectivo_recibido' => 'efectivo recibido']);
        $caja = $this->cajaService->cajaAbierta($request->user());
        $resultado = $this->pagoService->aplicar($pedido, $request->input('pagos', []), $caja);

        $msg = 'Cobro registrado.';
        if ($resultado->cambio > 0) {
            $msg .= ' Entregar cambio: Bs ' . number_format($resultado->cambio, 2) . '.';
        }
        $msg .= $resultado->saldo > 0 ? ' Saldo pendiente: Bs ' . number_format($resultado->saldo, 2) . '.' : ' Pedido pagado.';
        $r = redirect()->route('pedidos.nota', $pedido)->with('ok', $msg);

        return $resultado->cambioInsuficiente ? $r->with('aviso', 'Ojo: el cambio es mayor que el efectivo que había en caja.') : $r;
    }
}
