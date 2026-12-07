<?php

namespace App\Http\Controllers;

use App\Models\Ingrediente;
use App\Models\Proveedor;
use App\Models\Reposicion;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Compras / reposiciones: registrar de dónde vino cada ingrediente y ver el historial. */
class CompraController extends Controller
{
    public function index(Request $request): View
    {
        $desde = $request->date('desde') ?? now()->subDays(6);
        $hasta = $request->date('hasta') ?? now();
        if ($desde->gt($hasta)) {
            [$desde, $hasta] = [$hasta, $desde];
        }
        $compras = Reposicion::with('ingrediente', 'proveedor', 'empleado')
            ->whereBetween('fecha', [$desde->copy()->startOfDay(), $hasta->copy()->endOfDay()])
            ->when($request->filled('ingrediente'), fn ($q) => $q->where('id_ingrediente', $request->ingrediente))
            ->latest('fecha')->get();

        return view('compras.index', ['compras' => $compras, 'desde' => $desde, 'hasta' => $hasta,
            'ingredientes' => Ingrediente::orderBy('nombre')->get()]);
    }

    public function create(Ingrediente $ingrediente): View
    {
        return view('compras.create', ['ingrediente' => $ingrediente->load('proveedor'),
            'proveedores' => Proveedor::orderBy('nombre')->get(),
            'ultimas' => Reposicion::with('proveedor')->where('id_ingrediente', $ingrediente->id_ingrediente)->latest('fecha')->limit(5)->get()]);
    }

    public function store(Request $request, Ingrediente $ingrediente, StockService $stock): RedirectResponse
    {
        $datos = $request->validate([
            'cantidad' => 'required|numeric|min:0.001|max:100000',
            'origen' => 'required|string',
            'lugar' => 'nullable|string|max:100',
            'costo' => 'nullable|numeric|min:0|max:1000000',
        ], [], ['cantidad' => 'cantidad', 'origen' => 'dónde se compró', 'lugar' => 'lugar', 'costo' => 'costo']);

        $proveedor = str_starts_with($datos['origen'], 'proveedor:') ? (int) substr($datos['origen'], 10) : null;
        if ($proveedor && ! Proveedor::whereKey($proveedor)->exists()) {
            $proveedor = null;
        }
        $stock->registrarCompra($ingrediente->id_ingrediente, ['cantidad' => $datos['cantidad'], 'id_proveedor' => $proveedor,
            'lugar' => $proveedor ? null : ($datos['lugar'] ?? null), 'costo' => $datos['costo'] ?? null], $request->user());
        $ingrediente->refresh();

        return redirect()->route('ingredientes.index')->with('ok', "Compra registrada: «{$ingrediente->nombre}» ahora tiene "
            . rtrim(rtrim(number_format((float) $ingrediente->stock, 3), '0'), '.') . " {$ingrediente->unidad_medida}.");
    }
}
