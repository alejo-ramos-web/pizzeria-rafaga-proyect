<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProveedorController extends Controller
{
    private const REGLAS = ['nombre' => 'required|string|max:100', 'telefono' => 'nullable|string|max:20', 'direccion' => 'nullable|string|max:150'];

    public function index(): View
    {
        return view('proveedores.index', ['proveedores' => Proveedor::withCount('ingredientes')->orderBy('nombre')->get()]);
    }

    public function create(): View
    {
        return view('proveedores.form', ['proveedor' => new Proveedor()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Proveedor::create($request->validate(self::REGLAS));

        return redirect()->route('proveedores.index')->with('ok', 'Proveedor registrado.');
    }

    public function edit(Proveedor $proveedor): View
    {
        return view('proveedores.form', compact('proveedor'));
    }

    public function update(Request $request, Proveedor $proveedor): RedirectResponse
    {
        $proveedor->update($request->validate(self::REGLAS));

        return redirect()->route('proveedores.index')->with('ok', 'Proveedor actualizado.');
    }

    public function destroy(Proveedor $proveedor): RedirectResponse
    {
        if ($proveedor->ingredientes()->exists()) {
            return back()->withErrors(['negocio' => 'No se puede borrar: el proveedor tiene ingredientes asignados.']);
        }
        if (\App\Models\Reposicion::where('id_proveedor', $proveedor->id_proveedor)->exists()) {
            return back()->withErrors(['negocio' => 'No se puede borrar: el proveedor aparece en el historial de compras.']);
        }
        $proveedor->delete();

        return back()->with('ok', 'Proveedor eliminado.');
    }
}
