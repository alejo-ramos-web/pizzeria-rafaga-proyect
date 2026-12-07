<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClienteController extends Controller
{
    private const REGLAS = ['nombre' => 'required|string|max:100', 'telefono' => 'nullable|string|max:20',
        'direccion' => 'nullable|string|max:150', 'email' => 'nullable|email|max:100'];

    public function index(Request $request): View
    {
        $clientes = Cliente::withCount('pedidos')->conPuntos()
            ->withSum(['pedidos as consumo' => fn ($p) => $p->where('estado', 'entregado')], 'total')
            ->when($request->filled('buscar'), fn ($q) => $q->where('nombre', 'like', '%' . $request->buscar . '%')
                ->orWhere('telefono', 'like', '%' . $request->buscar . '%'))
            ->orderBy('nombre')->paginate(15)->withQueryString();

        return view('clientes.index', compact('clientes'));
    }

    public function create(): View
    {
        return view('clientes.form', ['cliente' => new Cliente()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $cliente = Cliente::create($request->validate(self::REGLAS));

        return redirect($request->input('volver', route('clientes.index')))->with('ok', "Cliente «{$cliente->nombre}» registrado.");
    }

    /**
     * Alta rápida desde «Nuevo pedido» (sin salir de la venta). Si el teléfono ya existe,
     * devuelve ese cliente en lugar de duplicarlo.
     */
    public function rapido(Request $request): JsonResponse
    {
        $datos = $request->validate(['nombre' => 'required|string|max:100', 'telefono' => 'nullable|string|max:20'],
            [], ['telefono' => 'teléfono']);
        $digitos = preg_replace('/\D/', '', (string) ($datos['telefono'] ?? ''));
        $cliente = $digitos === '' ? null : Cliente::whereNotNull('telefono')->get()
            ->first(fn ($c) => preg_replace('/\D/', '', $c->telefono) === $digitos);
        $existia = $cliente !== null;
        $cliente ??= Cliente::create(['nombre' => trim($datos['nombre']), 'telefono' => $datos['telefono'] ?? null]);

        return response()->json(['id' => $cliente->id_cliente, 'nombre' => $cliente->nombre, 'telefono' => $cliente->telefono,
            'puntos' => $cliente->puntos(), 'existia' => $existia], $existia ? 200 : 201);
    }

    public function edit(Cliente $cliente): View
    {
        return view('clientes.form', compact('cliente'));
    }

    public function update(Request $request, Cliente $cliente): RedirectResponse
    {
        $cliente->update($request->validate(self::REGLAS));

        return redirect()->route('clientes.index')->with('ok', 'Cliente actualizado.');
    }

    public function destroy(Cliente $cliente): RedirectResponse
    {
        if ($cliente->pedidos()->exists()) {
            return back()->withErrors(['negocio' => 'No se puede borrar: el cliente tiene pedidos registrados.']);
        }
        $cliente->delete();

        return back()->with('ok', 'Cliente eliminado.');
    }
}
