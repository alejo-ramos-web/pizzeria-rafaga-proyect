<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\DetallePedido;
use App\Models\Ingrediente;
use App\Models\Pizza;
use App\Models\Tamano;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Menú y recetas: cada pizza con su foto, su precio por tamaño y los ingredientes que usa. */
class PizzaController extends Controller
{
    public function index(StockService $stock): View
    {
        $pizzas = Pizza::with('categoria', 'ingredientes', 'tamanos.masa')->orderBy('id_categoria')->orderBy('nombre')->get()
            ->each(fn ($p) => $p->disponible = $stock->disponibilidad($p));

        return view('pizzas.index', ['pizzas' => $pizzas, 'tamanos' => Tamano::orderBy('factor')->get()]);
    }

    public function create(): View
    {
        return $this->form(new Pizza(['activa' => true]));
    }

    public function edit(Pizza $pizza): View
    {
        return $this->form($pizza->load('ingredientes', 'tamanos'));
    }

    private function form(Pizza $pizza): View
    {
        $masas = Tamano::pluck('id_ingrediente_masa');

        return view('pizzas.form', ['pizza' => $pizza, 'categorias' => Categoria::orderBy('nombre_categoria')->get(),
            'tamanos' => Tamano::orderBy('factor')->get(),
            // las masas no van en la receta: cada tamaño ya usa la suya
            'ingredientes' => Ingrediente::whereNotIn('id_ingrediente', $masas)->orderBy('nombre')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        [$datos, $receta, $precios] = $this->validar($request);
        $datos['imagen'] = $this->guardarImagen($request, $datos['nombre']);
        DB::transaction(function () use ($datos, $receta, $precios) {
            $pizza = Pizza::create($datos);
            $pizza->ingredientes()->sync($receta);
            $pizza->tamanos()->sync($precios);
        });

        return redirect()->route('pizzas.index')->with('ok', "Pizza «{$datos['nombre']}» registrada.");
    }

    public function update(Request $request, Pizza $pizza): RedirectResponse
    {
        [$datos, $receta, $precios] = $this->validar($request, $pizza);
        if ($nueva = $this->guardarImagen($request, $datos['nombre'])) {
            $this->borrarImagen($pizza);
            $datos['imagen'] = $nueva;
        }
        DB::transaction(function () use ($pizza, $datos, $receta, $precios) {
            $pizza->update($datos);
            $pizza->ingredientes()->sync($receta);
            $pizza->tamanos()->sync($precios);
        });

        return redirect()->route('pizzas.index')->with('ok', "Pizza «{$pizza->nombre}» actualizada.");
    }

    public function destroy(Pizza $pizza): RedirectResponse
    {
        if (DetallePedido::where('id_pizza', $pizza->id_pizza)->exists()) {
            $pizza->update(['activa' => false]);
            return back()->with('ok', "«{$pizza->nombre}» tiene pedidos: se ocultó del menú en lugar de borrarla.");
        }
        $this->borrarImagen($pizza);
        $pizza->delete();

        return back()->with('ok', 'Pizza eliminada.');
    }

    /** @return array{0: array, 1: array, 2: array} [datos, receta para sync, precios para sync] */
    private function validar(Request $request, ?Pizza $pizza = null): array
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100',
            'id_categoria' => 'required|exists:categorias,id_categoria', 'activa' => 'nullable|boolean',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'precios' => 'required|array', 'precios.*' => 'nullable|numeric|min:0.5|max:9999',
            'receta' => 'nullable|array', 'receta.*' => 'nullable|numeric|min:0|max:100',
        ], [], ['id_categoria' => 'categoría', 'precios.*' => 'precio', 'receta.*' => 'cantidad de la receta', 'imagen' => 'foto']);

        $precios = collect($datos['precios'])->filter(fn ($p) => $p !== null && $p !== '')
            ->mapWithKeys(fn ($p, $id) => [(int) $id => ['precio' => round((float) $p, 2)]])->all();
        if (! $precios) {
            throw \Illuminate\Validation\ValidationException::withMessages(['precios' => 'Pon el precio de al menos un tamaño.']);
        }
        $receta = collect($datos['receta'] ?? [])->filter(fn ($c) => (float) $c > 0)
            ->mapWithKeys(fn ($c, $id) => [(int) $id => ['cantidad' => (float) $c]])->all();
        unset($datos['receta'], $datos['precios'], $datos['imagen']);
        $datos['activa'] = $request->boolean('activa');

        return [$datos, $receta, $precios];
    }

    /** Guarda la foto en public/img/pizzas (sin configuración extra en XAMPP). */
    private function guardarImagen(Request $request, string $nombre): ?string
    {
        if (! $request->hasFile('imagen')) {
            return null;
        }
        $archivo = $request->file('imagen');
        $nombreArchivo = Str::slug($nombre) . '-' . now()->format('YmdHis') . '.' . $archivo->extension();
        $archivo->move(public_path('img/pizzas'), $nombreArchivo);

        return $nombreArchivo;
    }

    private function borrarImagen(Pizza $pizza): void
    {
        // solo borra fotos subidas desde el sistema (llevan fecha en el nombre); las de ejemplo se conservan
        if ($pizza->imagen && preg_match('/-\d{14}\./', $pizza->imagen) && is_file($ruta = public_path('img/pizzas/' . $pizza->imagen))) {
            @unlink($ruta);
        }
    }
}
