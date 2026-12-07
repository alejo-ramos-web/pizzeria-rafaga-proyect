<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Services\ReporteService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private ReporteService $reportes)
    {
    }

    public function index(): View
    {
        $hoy = now();

        return view('dashboard', [
            'ventas' => $this->reportes->ventas($hoy, $hoy),
            'porHora' => $this->reportes->ventasPorHora($hoy),
            'porCobrar' => $this->reportes->porCobrar(),
            'masVendida' => $this->reportes->masVendida($hoy, $hoy),
            'enCocina' => Pedido::whereIn('estado', ['nuevo', 'en_horno', 'listo'])->selectRaw('estado, COUNT(*) n')->groupBy('estado')->pluck('n', 'estado'),
            'webPorConfirmar' => Pedido::where('estado', 'por_confirmar')->count(),
            'ultimos' => Pedido::with('cliente', 'pagos')->latest('fecha')->limit(6)->get(),
            'alcanza' => $this->reportes->alcanzaPara(),
            'stockBajo' => $this->reportes->stockBajo(),
        ]);
    }
}
