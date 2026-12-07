<?php

namespace App\Http\Controllers;

use App\Models\Ingrediente;
use App\Models\Proveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IngredienteController extends Controller
{
    private const REGLAS = ['nombre' => 'required|string|max:100', 'unidad_medida' => 'required|string|max:20',
        'stock' => 'required|numeric|min:0', 'stock_minimo' => 'required|numeric|min:0',
        'id_proveedor' => 'nullable|exists:proveedores,id_proveedor'];
    private const NOMBRES = ['unidad_medida' => 'unidad', 'stock_minimo' => 'stock mínimo', 'id_proveedor' => 'proveedor'];

    public function index(): View
    {
        return view('ingredientes.index', ['ingredientes' => Ingrediente::with('proveedor')->withCount('pizzas')->orderBy('nombre')->get()]);
    }

    public function create(): View
    {
        return view('ingredientes.form', ['ingrediente' => new Ingrediente(), 'proveedores' => Proveedor::orderBy('nombre')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Ingrediente::create($request->validate(self::REGLAS, [], self::NOMBRES));

        return redirect()->route('ingredientes.index')->with('ok', 'Ingrediente registrado.');
    }

    public function edit(Ingrediente $ingrediente): View
    {
        return view('ingredientes.form', ['ingrediente' => $ingrediente, 'proveedores' => Proveedor::orderBy('nombre')->get()]);
    }

    public function update(Request $request, Ingrediente $ingrediente): RedirectResponse
    {
        // el stock no se sobreescribe al editar: solo cambia con ventas, anulaciones o «Reponer»
        $reglas = self::REGLAS;
        unset($reglas['stock']);
        $ingrediente->update($request->validate($reglas, [], self::NOMBRES));

        return redirect()->route('ingredientes.index')->with('ok', "«{$ingrediente->nombre}» actualizado.");
    }

    public function destroy(Ingrediente $ingrediente): RedirectResponse
    {
        if ($ingrediente->pizzas()->exists()) {
            return back()->withErrors(['negocio' => 'No se puede borrar: el ingrediente está en una receta.']);
        }
        if (\App\Models\Tamano::where('id_ingrediente_masa', $ingrediente->id_ingrediente)->exists()) {
            return back()->withErrors(['negocio' => 'No se puede borrar: es la masa de un tamaño de pizza.']);
        }
        if (\App\Models\Reposicion::where('id_ingrediente', $ingrediente->id_ingrediente)->exists()) {
            return back()->withErrors(['negocio' => 'No se puede borrar: el ingrediente tiene compras en el historial.']);
        }
        $ingrediente->delete();

        return back()->with('ok', 'Ingrediente eliminado.');
    }
}
