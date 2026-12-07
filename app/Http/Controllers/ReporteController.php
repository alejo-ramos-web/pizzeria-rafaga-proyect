<?php

namespace App\Http\Controllers;

use App\Services\ReporteService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReporteController extends Controller
{
    public function __construct(private ReporteService $reportes)
    {
    }

    public function index(Request $request): View
    {
        $hasta = $request->date('hasta') ?? now();
        $desde = $request->date('desde') ?? $hasta->copy()->subDays(6);
        if ($desde->gt($hasta)) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        return view('reportes.index', [
            'desde' => $desde, 'hasta' => $hasta,
            'ventas' => $this->reportes->ventas($desde, $hasta),
            'porDia' => $this->reportes->ventasPorDia($desde, $hasta),
            'masVendidas' => $this->reportes->masVendidas($desde, $hasta),
            'porTamano' => $this->reportes->porTamano($desde, $hasta),
            'porOrigen' => $this->reportes->porOrigen($desde, $hasta),
            'mejoresClientes' => $this->reportes->mejoresClientes($desde, $hasta),
            'porMetodo' => $this->reportes->porMetodo($desde, $hasta),
            'cierres' => $this->reportes->cierres($desde, $hasta),
            'stockBajo' => $this->reportes->stockBajo(),
            'compras' => $this->reportes->compras($desde, $hasta),
        ]);
    }
}
