<?php

namespace App\Http\Controllers;

use App\Models\Pago;
use App\Models\Pedido;
use App\Services\ReporteService;
use App\Services\CajaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CajaController extends Controller
{
    public function __construct(private CajaService $cajaService)
    {
    }

    public function show(Request $request): View
    {
        $caja = $this->cajaService->abiertaDe($request->user());
        $resumen = $caja ? $this->cajaService->resumen($caja) : null;
        $movimientos = $caja ? Pago::with('pedido.cliente')->where('id_caja', $caja->id_caja)->latest('fecha_pago')->get() : collect();
        $ultimas = $request->user()->cajas()->whereNotNull('fecha_cierre')->latest('fecha_apertura')->limit(5)->get();

        return view('caja.show', compact('caja', 'resumen', 'movimientos', 'ultimas') + ['pendientes' => $this->pendientes()]);
    }

    /** Lo que queda sin terminar: se avisa antes de cerrar (no bloquea). */
    private function pendientes(): array
    {
        return ['porCobrar' => app(ReporteService::class)->porCobrar(),
            'web' => Pedido::where('estado', 'por_confirmar')->count()];
    }

    public function abrir(Request $request): RedirectResponse
    {
        $request->validate(['monto_inicial' => 'required|numeric|min:0'], [], ['monto_inicial' => 'monto inicial']);
        $this->cajaService->abrir($request->user(), (float) $request->monto_inicial);

        return redirect()->route('pedidos.create')->with('ok', 'Caja abierta con Bs ' . number_format((float) $request->monto_inicial, 2) . '.');
    }

    public function cerrar(Request $request): RedirectResponse
    {
        $request->validate(['monto_contado' => 'required|numeric|min:0', 'observacion' => 'nullable|string|max:255'], [],
            ['monto_contado' => 'monto contado', 'observacion' => 'observación']);
        $p = $this->pendientes();
        if (($p['porCobrar']['pedidos'] > 0 || $p['web'] > 0) && ! $request->boolean('cerrar_igual')) {
            return back()->withInput()->withErrors(['negocio' => 'Hay pedidos pendientes. Revísalos o marca «Cerrar igual» para cerrar la caja de todos modos.']);
        }
        $caja = $this->cajaService->cajaAbierta($request->user());
        $caja = $this->cajaService->cerrar($caja, (float) $request->monto_contado, $request->observacion);
        $dif = $caja->diferencia();

        return redirect()->route('caja.show')->with('ok', 'Caja cerrada. ' . ($dif == 0 ? 'Cuadra exacto.'
            : ($dif < 0 ? 'Faltante de Bs ' . number_format(-$dif, 2) . '.' : 'Sobrante de Bs ' . number_format($dif, 2) . '.')));
    }
}
