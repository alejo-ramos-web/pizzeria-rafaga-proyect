<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmpleadoController extends Controller
{
    public function index(): View
    {
        return view('empleados.index', ['empleados' => Empleado::orderBy('nombre')->get()]);
    }

    public function create(): View
    {
        return view('empleados.form', ['empleado' => new Empleado(['activo' => true, 'rol' => 'cajero'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request, null);
        Empleado::create($datos);

        return redirect()->route('empleados.index')->with('ok', "Empleado «{$datos['nombre']}» registrado.");
    }

    public function edit(Empleado $empleado): View
    {
        return view('empleados.form', compact('empleado'));
    }

    public function update(Request $request, Empleado $empleado): RedirectResponse
    {
        $datos = $this->validar($request, $empleado);
        if (empty($datos['password'])) {
            unset($datos['password']);   // si se deja vacía, no se cambia
        }
        if ($empleado->is($request->user()) && ($datos['rol'] !== 'admin' || ! $datos['activo'])) {
            return back()->withErrors(['negocio' => 'No puedes quitarte el rol de administrador ni desactivarte a ti mismo.']);
        }
        $empleado->update($datos);

        return redirect()->route('empleados.index')->with('ok', 'Empleado actualizado.');
    }

    public function destroy(Request $request, Empleado $empleado): RedirectResponse
    {
        if ($empleado->is($request->user())) {
            return back()->withErrors(['negocio' => 'No puedes eliminar tu propio usuario.']);
        }
        if ($empleado->pedidos()->exists() || $empleado->cajas()->exists() || \App\Models\Reposicion::where('id_empleado', $empleado->id_empleado)->exists()) {
            $empleado->update(['activo' => false]);
            return back()->with('ok', "«{$empleado->nombre}» tiene historial: se desactivó en lugar de borrarlo.");
        }
        $empleado->delete();

        return back()->with('ok', 'Empleado eliminado.');
    }

    private function validar(Request $request, ?Empleado $empleado): array
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100', 'cargo' => 'required|string|max:50', 'telefono' => 'nullable|string|max:20',
            'fecha_contratacion' => 'nullable|date',
            'usuario' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('empleados', 'usuario')->ignore($empleado?->id_empleado, 'id_empleado')],
            'password' => [$empleado ? 'nullable' : 'required', 'string', 'min:6', 'max:100'],
            'rol' => ['required', Rule::in(array_keys(Empleado::ROLES))],
        ], [], ['fecha_contratacion' => 'fecha de contratación', 'password' => 'contraseña']);
        $datos['activo'] = $request->boolean('activo');

        return $datos;
    }
}
