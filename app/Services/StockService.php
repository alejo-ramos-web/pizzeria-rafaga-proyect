<?php

namespace App\Services;

use App\Exceptions\NegocioException;
use App\Exceptions\StockInsuficienteException;
use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Reposicion;
use App\Models\Pizza;
use App\Models\Tamano;
use App\Repositories\Contracts\IngredienteRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Inventario: verifica, descuenta y repone ingredientes.
 * Cada pizza gasta: 1 masa de su tamaño + su receta (de la mediana) × el factor del tamaño.
 */
class StockService
{
    public function __construct(private IngredienteRepositoryInterface $ingredientes)
    {
    }

    /**
     * Suma lo que necesita un pedido por ingrediente.
     *
     * @param  array<int, array{id_pizza:int, id_tamano:int, cantidad:int}>  $lineas
     * @return array<int,float> [id_ingrediente => cantidad total]
     */
    public function requerimientos(array $lineas): array
    {
        $pizzas = Pizza::with('ingredientes')->whereIn('id_pizza', array_column($lineas, 'id_pizza'))->get()->keyBy('id_pizza');
        $tamanos = Tamano::whereIn('id_tamano', array_column($lineas, 'id_tamano'))->get()->keyBy('id_tamano');
        $necesario = [];
        foreach ($lineas as $l) {
            $pizza = $pizzas[$l['id_pizza']];
            $tamano = $tamanos[$l['id_tamano']];
            $masa = $tamano->id_ingrediente_masa;
            $necesario[$masa] = ($necesario[$masa] ?? 0) + $l['cantidad'];
            foreach ($pizza->ingredientes as $ingrediente) {
                $id = $ingrediente->id_ingrediente;
                $necesario[$id] = ($necesario[$id] ?? 0) + (float) $ingrediente->pivot->cantidad * (float) $tamano->factor * $l['cantidad'];
            }
        }

        return array_map(fn ($c) => round($c, 3), $necesario);
    }

    /** @throws StockInsuficienteException si algún ingrediente no alcanza. */
    public function verificar(array $lineas): void
    {
        foreach ($this->requerimientos($lineas) as $id => $cantidad) {
            $ingrediente = $this->ingredientes->buscar($id);
            if ((float) $ingrediente->stock + 0.0005 < $cantidad) {
                throw new StockInsuficienteException($ingrediente->nombre, $cantidad - (float) $ingrediente->stock);
            }
        }
    }

    public function descontar(array $lineas): void
    {
        foreach ($this->requerimientos($lineas) as $id => $cantidad) {
            $this->ingredientes->ajustarStock($id, -$cantidad);
        }
    }

    /** Devuelve al stock lo que usó un pedido (al anularlo). */
    public function reponer(Pedido $pedido): void
    {
        foreach ($this->requerimientos(self::lineasDe($pedido)) as $id => $cantidad) {
            $this->ingredientes->ajustarStock($id, $cantidad);
        }
    }

    /**
     * Compra o reposición: guarda de dónde vino (proveedor o mercado u otro lugar), el costo y quién la registró,
     * y SUMA al stock (no lo sobreescribe). Todo o nada.
     *
     * @param  array{cantidad: float, id_proveedor?: ?int, lugar?: ?string, costo?: ?float}  $datos
     */
    public function registrarCompra(int $idIngrediente, array $datos, Empleado $quien): Reposicion
    {
        $cantidad = round((float) ($datos['cantidad'] ?? 0), 3);
        if ($cantidad <= 0) {
            throw new NegocioException('La cantidad comprada debe ser mayor a cero.');
        }
        $proveedor = $datos['id_proveedor'] ?? null;
        $lugar = trim((string) ($datos['lugar'] ?? '')) ?: null;
        if (! $proveedor && ! $lugar) {
            throw new NegocioException('Indica dónde se compró: un proveedor o el lugar (por ejemplo, Mercado Yapacaní).');
        }

        return DB::transaction(function () use ($idIngrediente, $cantidad, $proveedor, $lugar, $datos, $quien) {
            $compra = Reposicion::create(['id_ingrediente' => $idIngrediente, 'cantidad' => $cantidad,
                'id_proveedor' => $proveedor ?: null, 'lugar' => $proveedor ? null : $lugar,
                'costo' => isset($datos['costo']) && $datos['costo'] !== '' ? round((float) $datos['costo'], 2) : null,
                'id_empleado' => $quien->id_empleado, 'fecha' => now()]);
            $this->ingredientes->ajustarStock($idIngrediente, $cantidad);

            return $compra;
        });
    }

    /** Cuántas pizzas de ese tamaño salen con el stock actual. */
    public function alcanzaPara(Pizza $pizza, Tamano $tamano): int
    {
        $tamano->loadMissing('masa');
        $pizza->loadMissing('ingredientes');
        $max = (int) floor((float) $tamano->masa->stock + 0.0005);   // 1 masa por pizza
        foreach ($pizza->ingredientes as $i) {
            $porPizza = (float) $i->pivot->cantidad * (float) $tamano->factor;
            if ($porPizza > 0) {
                $max = min($max, (int) floor(((float) $i->stock + 0.0005) / $porPizza));
            }
        }

        return max(0, $max);
    }

    /**
     * Disponibilidad de cada tamaño que se vende de la pizza.
     *
     * @return array<int, array{tamano:Tamano, precio:float, alcanza:int}> por id_tamano
     */
    public function disponibilidad(Pizza $pizza): array
    {
        $pizza->loadMissing('tamanos.masa', 'ingredientes');
        $res = [];
        foreach ($pizza->tamanos as $t) {
            $res[$t->id_tamano] = ['tamano' => $t, 'precio' => (float) $t->pivot->precio,
                'alcanza' => $pizza->agotadaHoy() ? 0 : $this->alcanzaPara($pizza, $t)];
        }

        return $res;
    }

    /** @return array<int, array{id_pizza:int, id_tamano:int, cantidad:int}> */
    public static function lineasDe(Pedido $pedido): array
    {
        $pedido->loadMissing('detalles');

        return $pedido->detalles->map(fn ($d) => ['id_pizza' => (int) $d->id_pizza, 'id_tamano' => (int) $d->id_tamano,
            'cantidad' => (int) $d->cantidad])->values()->all();
    }
}
