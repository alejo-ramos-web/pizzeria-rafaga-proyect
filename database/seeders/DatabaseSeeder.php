<?php

namespace Database\Seeders;

use App\Models\Caja;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Ingrediente;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\Pizza;
use App\Models\Proveedor;
use App\Models\Reposicion;
use App\Models\Tamano;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Datos de ejemplo de la Pizzería Ráfaga (caso de estudio ficticio).
 * El pedido #1 es el mismo del diagrama de objetos.
 * Usuarios: admin / admin123 · cajero / cajero123 · cocina / cocina123
 * Cada pizza gasta 1 masa de su tamaño + la receta (de la mediana) × el factor del tamaño.
 */
class DatabaseSeeder extends Seeder
{
    private array $pizzas = [];

    /** @var array<string, Tamano> */
    private array $tamanos = [];

    public function run(): void
    {
        // ---------- catálogo ----------
        $clasicas = Categoria::create(['nombre_categoria' => 'Clásicas', 'descripcion' => 'Pizzas tradicionales']);
        $especiales = Categoria::create(['nombre_categoria' => 'Especiales', 'descripcion' => 'Combinaciones dulces y saladas']);

        $lacteos = Proveedor::create(['nombre' => 'Lácteos del Valle', 'telefono' => '555-4321', 'direccion' => 'Av. Central 45']);
        $frutas = Proveedor::create(['nombre' => 'Frutas Ichilo', 'telefono' => '555-7788', 'direccion' => 'Mercado Central, puesto 12']);
        $carnes = Proveedor::create(['nombre' => 'Carnes Yapacaní', 'telefono' => '555-2290', 'direccion' => 'Calle Sucre 210']);
        $trigal = Proveedor::create(['nombre' => 'Distribuidora El Trigal', 'telefono' => '555-6011', 'direccion' => 'Av. 25 de Mayo 88']);

        $ing = [];
        foreach ([
            // masas preparadas por tamaño (se hacen en el local; se cargan con «Registrar compra», lugar «Preparadas en el local»)
            ['Masa personal', 'unid', 20, 5, $trigal], ['Masa mediana', 'unid', 30, 8, $trigal], ['Masa familiar', 'unid', 15, 5, $trigal],
            ['Mozzarella', 'kg', 12.8, 5, $lacteos], ['Piña', 'kg', 0.6, 1, $frutas],
            ['Salsa de tomate', 'l', 6, 2, $trigal], ['Pepperoni', 'kg', 3.2, 1, $carnes], ['Jamón', 'kg', 4, 1, $carnes],
            ['Tomate', 'kg', 5, 1, $frutas], ['Orégano', 'kg', 0.5, 0.1, $trigal], ['Champiñones', 'kg', 2, 0.5, $frutas],
            ['Pimiento morrón', 'kg', 2.5, 0.5, $frutas], ['Cebolla', 'kg', 3, 0.5, $frutas], ['Chorizo', 'kg', 2.5, 1, $carnes],
            ['Aceitunas negras', 'kg', 1.5, 0.3, $frutas], ['Albahaca', 'kg', 0.4, 0.1, $frutas], ['Aceite de oliva', 'l', 2, 0.5, $trigal],
        ] as [$nombre, $unidad, $stock, $minimo, $prov]) {
            $ing[$nombre] = Ingrediente::create(['nombre' => $nombre, 'unidad_medida' => $unidad, 'stock' => $stock,
                'stock_minimo' => $minimo, 'id_proveedor' => $prov->id_proveedor]);
        }

        foreach ([['Personal', 25, 0.60], ['Mediana', 30, 1.00], ['Familiar', 40, 1.50]] as [$nombre, $cm, $factor]) {
            $this->tamanos[$nombre] = Tamano::create(['nombre' => $nombre, 'diametro_cm' => $cm, 'factor' => $factor,
                'id_ingrediente_masa' => $ing['Masa ' . mb_strtolower($nombre)]->id_ingrediente]);
        }

        // receta de la MEDIANA (la personal usa × 0.6 y la familiar × 1.5) · precios: [personal, mediana, familiar]
        $recetas = [
            ['Margarita', [5.00, 8.50, 13.00], $clasicas, 'margarita.jpg', ['Mozzarella' => .2, 'Salsa de tomate' => .08, 'Tomate' => .1, 'Albahaca' => .005, 'Aceite de oliva' => .01]],
            ['Pepperoni', [6.00, 10.00, 15.00], $clasicas, 'pepperoni.jpg', ['Mozzarella' => .2, 'Salsa de tomate' => .08, 'Pepperoni' => .1, 'Orégano' => .005]],
            ['Hawaiana', [7.00, 11.50, 18.00], $especiales, 'hawaiana.jpg', ['Mozzarella' => .2, 'Piña' => .15, 'Jamón' => .1, 'Salsa de tomate' => .08]],
            ['Napolitana', [5.50, 9.50, 14.50], $clasicas, 'napolitana.jpg', ['Mozzarella' => .2, 'Salsa de tomate' => .08, 'Tomate' => .15, 'Aceitunas negras' => .04, 'Albahaca' => .004, 'Orégano' => .005]],
            ['Vegetariana', [6.50, 11.00, 16.50], $especiales, 'vegetariana.jpg', ['Mozzarella' => .2, 'Salsa de tomate' => .08, 'Champiñones' => .1, 'Pimiento morrón' => .08, 'Cebolla' => .06]],
            ['Ráfaga de la casa', [8.00, 13.50, 20.00], $especiales, 'rafaga-de-la-casa.jpg', ['Mozzarella' => .25, 'Salsa de tomate' => .1, 'Pepperoni' => .08, 'Chorizo' => .08, 'Pimiento morrón' => .05, 'Cebolla' => .05]],
        ];
        foreach ($recetas as [$nombre, $precios, $cat, $imagen, $receta]) {
            $pizza = Pizza::create(['nombre' => $nombre, 'id_categoria' => $cat->id_categoria, 'imagen' => $imagen, 'activa' => true]);
            foreach ($receta as $ingNombre => $cantidad) {
                $pizza->ingredientes()->attach($ing[$ingNombre]->id_ingrediente, ['cantidad' => $cantidad]);
            }
            foreach (['Personal', 'Mediana', 'Familiar'] as $i => $t) {
                $pizza->tamanos()->attach($this->tamanos[$t]->id_tamano, ['precio' => $precios[$i]]);
            }
            $this->pizzas[$nombre] = $pizza->load('tamanos');
        }

        // ---------- personas ----------
        $laura = Empleado::create(['nombre' => 'Laura Gómez', 'cargo' => 'Cajera', 'telefono' => '555-9876', 'fecha_contratacion' => '2024-03-15',
            'usuario' => 'cajero', 'password' => 'cajero123', 'rol' => 'cajero', 'activo' => true]);
        $rosa = Empleado::create(['nombre' => 'Rosa Méndez', 'cargo' => 'Administradora', 'telefono' => '555-1100', 'fecha_contratacion' => '2023-08-01',
            'usuario' => 'admin', 'password' => 'admin123', 'rol' => 'admin', 'activo' => true]);
        Empleado::create(['nombre' => 'Mario Rojas', 'cargo' => 'Pizzero', 'telefono' => '555-3344', 'fecha_contratacion' => '2024-06-10',
            'usuario' => 'cocina', 'password' => 'cocina123', 'rol' => 'cocina', 'activo' => true]);

        $carlos = Cliente::create(['nombre' => 'Carlos Pérez', 'telefono' => '555-1234', 'direccion' => 'Calle 10 #5-20', 'email' => 'carlos@mail.com']);
        $mostrador = Cliente::create(['nombre' => 'Cliente mostrador', 'telefono' => null, 'direccion' => null, 'email' => null]);
        $clientes = [$carlos, $mostrador,
            Cliente::create(['nombre' => 'Ana Rojas', 'telefono' => '7712-3456', 'direccion' => 'Barrio 1ro de Mayo', 'email' => null]),
            Cliente::create(['nombre' => 'Luis Vaca', 'telefono' => '7745-9012', 'direccion' => 'Av. Principal s/n', 'email' => null]),
            Cliente::create(['nombre' => 'María Suárez', 'telefono' => '7701-5566', 'direccion' => 'Calle Junín 33', 'email' => 'maria@mail.com'])];

        // ---------- pedido #1 del diagrama de objetos ----------
        $caja1 = Caja::create(['id_empleado' => $laura->id_empleado, 'fecha_apertura' => '2026-10-19 11:30:00', 'monto_inicial' => 140]);
        $this->pedido($carlos, $laura, Carbon::parse('2026-10-19 19:30'), [['Margarita', 'Mediana', 2], ['Hawaiana', 'Mediana', 1]], 'entregado',
            [['efectivo', 28.50, 50.00, '2026-10-19 19:35:00']], $caja1);
        $this->cerrar($caja1, Carbon::parse('2026-10-19 22:10'));

        // ---------- historial de los últimos 6 días (para reportes) ----------
        mt_srand(2026);
        $menu = array_keys($this->pizzas);
        for ($dias = 6; $dias >= 1; $dias--) {
            $dia = now()->subDays($dias)->startOfDay();
            $caja = Caja::create(['id_empleado' => $laura->id_empleado, 'fecha_apertura' => $dia->copy()->setTime(11, 30), 'monto_inicial' => 140]);
            $n = mt_rand(4, 8);
            for ($i = 0; $i < $n; $i++) {
                $hora = [12, 12, 13, 19, 19, 20, 20, 21][mt_rand(0, 7)];
                $fecha = $dia->copy()->setTime($hora, mt_rand(0, 59));
                $items = [];
                foreach ((array) array_rand(array_flip($menu), mt_rand(1, 2)) as $p) {
                    $items[] = [$p, ['Personal', 'Mediana', 'Mediana', 'Mediana', 'Familiar', 'Familiar'][mt_rand(0, 5)], mt_rand(1, 2)];
                }
                $total = $this->total($items);
                $pagos = mt_rand(1, 10) <= 7
                    ? [['efectivo', $total, $this->billete($total), $fecha->copy()->addMinutes(3)]]
                    : [['qr', $total, null, $fecha->copy()->addMinutes(3)]];
                $web = mt_rand(1, 10) <= 2;   // ~20 % llegan por la página
                $this->pedido($clientes[mt_rand(0, 4)], $laura, $fecha, $items, 'entregado', $pagos, $caja, null, $web ? 'web' : 'mostrador');
            }
            if ($dias === 3) {   // un pedido anulado antes de cobrar
                $this->pedido($mostrador, $laura, $dia->copy()->setTime(20, 15), [['Pepperoni', 'Mediana', 1]], 'anulado', [], $caja,
                    'El cliente se retiró antes de pagar');
            }
            $this->cerrar($caja, $dia->copy()->setTime(22, 0), $dias === 2 ? -5.0 : 0.0);
        }

        // ---------- hoy: caja abierta y pedidos en curso (para la demo) ----------
        $hoy = Caja::create(['id_empleado' => $laura->id_empleado, 'fecha_apertura' => now()->subHours(3), 'monto_inicial' => 140]);
        $this->pedido($clientes[2], $laura, now()->subMinutes(95), [['Pepperoni', 'Mediana', 1], ['Margarita', 'Mediana', 1]], 'entregado',
            [['efectivo', 18.50, 20.00, now()->subMinutes(94)]], $hoy);
        $this->pedido($clientes[3], $laura, now()->subMinutes(25), [['Ráfaga de la casa', 'Familiar', 1], ['Vegetariana', 'Personal', 1]], 'en_horno',
            [['qr', 10.00, null, now()->subMinutes(24)], ['efectivo', 16.50, 20.00, now()->subMinutes(24)]], $hoy);
        $this->pedido($mostrador, $laura, now()->subMinutes(8), [['Napolitana', 'Mediana', 2]], 'nuevo', [], $hoy);   // pagará después
        // pedido web ya confirmado y listo: paga al recoger
        $this->pedido($clientes[4], $laura, now()->subMinutes(30), [['Hawaiana', 'Personal', 2]], 'listo', [], $hoy, null, 'web');
        // pedido web que acaba de llegar: el cajero debe confirmarlo (aún no descontó stock)
        $jorge = Cliente::create(['nombre' => 'Jorge Antelo', 'telefono' => '7790-4411', 'direccion' => null, 'email' => null]);
        $this->pedido($jorge, null, now()->subMinutes(3), [['Pepperoni', 'Familiar', 1], ['Margarita', 'Personal', 1]], 'por_confirmar', [], $hoy, null, 'web');

        // ---------- historial de compras (el stock inicial ya las incluye: solo es el registro) ----------
        foreach ([
            [20, 'Mozzarella', 5, $lacteos, null, 360.00, $rosa], [18, 'Pepperoni', 2, $carnes, null, 190.00, $rosa],
            [12, 'Salsa de tomate', 4, $trigal, null, 72.00, $rosa], [9, 'Piña', 2, null, 'Mercado Yapacaní', 24.00, $rosa],
            [6, 'Mozzarella', 4, $lacteos, null, 288.00, $rosa], [5, 'Tomate', 3, null, 'Mercado Yapacaní', 21.00, $rosa],
            [4, 'Masa mediana', 30, null, 'Preparadas en el local', null, $rosa], [4, 'Masa familiar', 15, null, 'Preparadas en el local', null, $rosa],
            [3, 'Jamón', 2, $carnes, null, 130.00, $rosa], [2, 'Albahaca', 0.2, null, 'Feria del domingo', 8.00, $rosa],
            [1, 'Masa personal', 20, null, 'Preparadas en el local', null, $rosa], [1, 'Champiñones', 1, $frutas, null, 45.00, $rosa],
        ] as [$dias, $nombre, $cantidad, $prov, $lugar, $costo, $quien]) {
            Reposicion::create(['id_ingrediente' => $ing[$nombre]->id_ingrediente, 'cantidad' => $cantidad, 'id_proveedor' => $prov?->id_proveedor,
                'lugar' => $lugar, 'costo' => $costo, 'id_empleado' => $quien->id_empleado, 'fecha' => now()->subDays($dias)->setTime(9, 30)]);
        }
    }

    private function precio(string $pizza, string $tamano): float
    {
        return (float) $this->pizzas[$pizza]->precioDe($this->tamanos[$tamano]->id_tamano);
    }

    /** @param  array<int, array{0:string, 1:string, 2:int}>  $items  [pizza, tamaño, cantidad] */
    private function total(array $items): float
    {
        return round(array_sum(array_map(fn ($i) => $this->precio($i[0], $i[1]) * $i[2], $items)), 2);
    }

    private function billete(float $total): float
    {
        foreach ([10, 20, 50, 100, 200] as $b) {
            if ($b >= $total) {
                return mt_rand(0, 2) === 0 ? $total : (float) $b;
            }
        }
        return $total;
    }

    private function pedido(Cliente $c, ?Empleado $e, Carbon $fecha, array $items, string $estado, array $pagos, Caja $caja,
        ?string $motivo = null, string $origen = 'mostrador'): Pedido
    {
        $pedido = Pedido::create(['id_cliente' => $c->id_cliente, 'id_empleado' => $e?->id_empleado, 'origen' => $origen, 'fecha' => $fecha,
            'descuento' => 0, 'total' => $this->total($items), 'estado' => $estado, 'motivo_anulacion' => $motivo]);
        foreach ($items as [$nombre, $tamano, $cantidad]) {
            $precio = $this->precio($nombre, $tamano);
            $pedido->detalles()->create(['id_pizza' => $this->pizzas[$nombre]->id_pizza, 'id_tamano' => $this->tamanos[$tamano]->id_tamano,
                'cantidad' => $cantidad, 'precio_unitario' => $precio, 'subtotal' => round($precio * $cantidad, 2)]);
        }
        foreach ($pagos as [$metodo, $monto, $recibido, $cuando]) {
            Pago::create(['id_pedido' => $pedido->id_pedido, 'id_caja' => $caja->id_caja, 'metodo_pago' => $metodo,
                'monto' => $monto, 'monto_recibido' => $recibido, 'fecha_pago' => $cuando]);
        }
        return $pedido;
    }

    private function cerrar(Caja $caja, Carbon $cuando, float $diferencia = 0.0): void
    {
        $esperado = round((float) $caja->monto_inicial + (float) Pago::where('id_caja', $caja->id_caja)->where('metodo_pago', 'efectivo')->sum('monto'), 2);
        $caja->update(['fecha_cierre' => $cuando, 'monto_esperado' => $esperado, 'monto_contado' => $esperado + $diferencia,
            'observacion' => $diferencia ? 'Faltante de Bs 5: se dio cambio de más en un pedido' : null]);
    }
}
