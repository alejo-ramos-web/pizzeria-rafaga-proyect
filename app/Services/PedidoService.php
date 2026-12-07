<?php

namespace App\Services;

use App\Exceptions\CajaCerradaException;
use App\Exceptions\NegocioCerradoException;
use App\Exceptions\NegocioException;
use App\Exceptions\TransicionInvalidaException;
use App\Models\Caja;
use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Pizza;
use App\Repositories\Contracts\PedidoRepositoryInterface;
use Illuminate\Support\Facades\DB;

/** Pedidos: registrar en mostrador (con stock y cobro), recibir pedidos web, confirmar, anular y cambiar de estado. */
class PedidoService
{
    public function __construct(
        private PedidoRepositoryInterface $pedidos,
        private StockService $stock,
        private PagoService $pagos,
        private CajaService $cajas,
    ) {
    }

    /**
     * Venta en mostrador: verifica stock, guarda, descuenta y cobra (todo o nada).
     *
     * @param  array{id_cliente:int, items:array<int,array<int,int>>, descuento_pct?:float, pagos?:array}  $datos
     *                                                                                                       items = [id_pizza => [id_tamano => cantidad]]
     */
    public function registrar(array $datos, Empleado $cajero, Caja $caja): Pedido
    {
        [$lineas, $detalles, $subtotal] = $this->armarLineas($datos['items'] ?? []);
        $pct = (float) ($datos['descuento_pct'] ?? 0);
        if ($pct < 0 || $pct > 100) {
            throw new NegocioException('El descuento debe estar entre 0 y 100 %.');
        }
        $descuento = round($subtotal * $pct / 100, 2);

        return DB::transaction(function () use ($datos, $lineas, $detalles, $subtotal, $descuento, $cajero, $caja) {
            $this->stock->verificar($lineas);
            $pedido = $this->pedidos->crear([
                'id_cliente' => $datos['id_cliente'],
                'nombre_referencia' => trim((string) ($datos['nombre_referencia'] ?? '')) ?: null,
                'id_empleado' => $cajero->id_empleado,
                'origen' => 'mostrador',
                'fecha' => now(),
                'descuento' => $descuento,
                'total' => round($subtotal - $descuento, 2),
                'estado' => 'nuevo',
            ], $detalles);
            $this->stock->descontar($lineas);
            $pedido->ultimoCobro = $this->pagos->aplicar($pedido, $datos['pagos'] ?? [], $caja);

            return $pedido;
        });
    }

    /**
     * Pedido en línea "para recoger": queda por confirmar. NO descuenta stock todavía
     * (así un pedido de broma no aparta ingredientes); se paga al recoger.
     *
     * @param  array{nombre:string, telefono:string, items:array}  $datos
     */
    public function registrarWeb(array $datos): Pedido
    {
        if (! $this->cajas->negocioAbierto()) {
            throw new NegocioCerradoException();
        }
        [$lineas, $detalles, $subtotal] = $this->armarLineas($datos['items'] ?? []);
        $telefono = preg_replace('/\D/', '', (string) $datos['telefono']);
        if (strlen($telefono) < 7) {
            throw new NegocioException('Escribe un teléfono válido (al menos 7 números).');
        }
        $this->stock->verificar($lineas);   // avisa al cliente si ya no alcanza (sin descontar)

        return DB::transaction(function () use ($datos, $telefono, $detalles, $subtotal) {
            $cliente = Cliente::whereNotNull('telefono')->get()
                ->first(fn ($c) => preg_replace('/\D/', '', $c->telefono) === $telefono)
                ?? Cliente::create(['nombre' => trim($datos['nombre']), 'telefono' => $datos['telefono']]);

            $pendientes = Pedido::where('id_cliente', $cliente->id_cliente)->where('estado', 'por_confirmar')->count();
            if ($pendientes >= config('rafaga.max_web_por_confirmar')) {
                throw new NegocioException('Ya tienes pedidos esperando confirmación. Espera a que la pizzería los confirme.');
            }

            return $this->pedidos->crear([
                'id_cliente' => $cliente->id_cliente,
                'id_empleado' => null,
                'origen' => 'web',
                'fecha' => now(),
                'descuento' => 0,
                'total' => round($subtotal, 2),
                'estado' => 'por_confirmar',
            ], $detalles);
        });
    }

    /** El cajero acepta el pedido web: ahora sí se verifica y descuenta el stock, y pasa a cocina. */
    public function confirmar(Pedido $pedido, Empleado $cajero): void
    {
        if ($pedido->estado !== 'por_confirmar') {
            throw new TransicionInvalidaException('Este pedido ya fue confirmado o rechazado.');
        }
        foreach ($pedido->load('detalles.pizza')->detalles as $d) {
            if ($d->pizza->agotadaHoy()) {
                throw new NegocioException("La {$d->pizza->nombre} está marcada como agotada hoy: rechaza el pedido o quita la marca.");
            }
        }
        DB::transaction(function () use ($pedido, $cajero) {
            $lineas = StockService::lineasDe($pedido);
            $this->stock->verificar($lineas);
            $this->stock->descontar($lineas);
            $pedido->id_empleado = $cajero->id_empleado;
            $this->pedidos->actualizarEstado($pedido, 'nuevo');
        });
    }

    /**
     * Anular (mostrador) o rechazar (web). Solo antes de entrar al horno.
     * Repone el stock si ya se había descontado y devuelve lo cobrado.
     */
    public function anular(Pedido $pedido, string $motivo, ?Caja $caja): void
    {
        if (! $pedido->puedePasarA('anulado')) {
            throw new TransicionInvalidaException('Solo se puede anular un pedido que todavía no entró al horno.');
        }
        if (trim($motivo) === '') {
            throw new NegocioException('Escribe el motivo de la anulación.');
        }
        $pedido->load('detalles', 'pagos');
        if ($pedido->pagado() > 0 && $caja === null) {
            throw new CajaCerradaException();   // hay dinero que devolver: necesita caja abierta
        }
        $stockDescontado = $pedido->estado !== 'por_confirmar';
        DB::transaction(function () use ($pedido, $motivo, $caja, $stockDescontado) {
            if ($stockDescontado) {
                $this->stock->reponer($pedido);
            }
            if ($caja) {
                $this->pagos->devolver($pedido, $caja);
            }
            $this->pedidos->actualizarEstado($pedido, 'anulado', $motivo);
        });
    }

    /**
     * Pedido web que quedó listo y nunca pasaron a recoger: se anula con motivo «No lo recogieron».
     * El stock NO vuelve (la pizza ya se horneó) y no hay dinero que devolver (solo si no se cobró nada).
     */
    public function noRecogido(Pedido $pedido): void
    {
        $pedido->load('pagos');
        if (! $pedido->esWeb() || $pedido->estado !== 'listo') {
            throw new TransicionInvalidaException('«No lo recogieron» es solo para pedidos de la página que están listos.');
        }
        if ($pedido->pagado() > 0) {
            throw new NegocioException('Este pedido ya tiene un cobro registrado: entrégalo o anula el cobro con el administrador.');
        }
        $this->pedidos->actualizarEstado($pedido, 'anulado', Pedido::NO_RECOGIDO);
    }

    public function cambiarEstado(Pedido $pedido, string $nuevo): void
    {
        if ($nuevo === 'anulado') {
            throw new TransicionInvalidaException('Para anular usa la opción «Anular pedido».');
        }
        if ($nuevo === 'nuevo' && $pedido->estado === 'por_confirmar') {
            throw new TransicionInvalidaException('Un pedido web se confirma con la opción «Confirmar».');
        }
        if (! $pedido->puedePasarA($nuevo)) {
            throw new TransicionInvalidaException('El pedido #' . $pedido->id_pedido . ' está «' . $pedido->estadoTexto()
                . '» y no puede pasar a «' . (Pedido::ESTADOS[$nuevo] ?? $nuevo) . '».');
        }
        if ($nuevo === 'entregado') {
            $saldo = $this->pagos->saldo($pedido);
            if ($saldo > 0.001) {
                throw new TransicionInvalidaException('Cobra el saldo de Bs ' . number_format($saldo, 2) . ' antes de entregar.');
            }
        }
        $this->pedidos->actualizarEstado($pedido, $nuevo);
    }

    /**
     * Convierte [id_pizza => [id_tamano => cantidad]] en líneas con precio.
     * Valida que la pizza esté en el menú, no esté agotada hoy y se venda en ese tamaño.
     *
     * @return array{0: array, 1: array, 2: float} [líneas para stock, detalles para guardar, subtotal]
     */
    private function armarLineas(array $items): array
    {
        $pedidas = [];
        foreach ($items as $idPizza => $porTamano) {
            foreach ((array) $porTamano as $idTamano => $cantidad) {
                if ((int) $cantidad > 0) {
                    $pedidas[] = ['id_pizza' => (int) $idPizza, 'id_tamano' => (int) $idTamano, 'cantidad' => (int) $cantidad];
                }
            }
        }
        if (! $pedidas) {
            throw new NegocioException('Agrega al menos una pizza al pedido.');
        }
        $pizzas = Pizza::with('tamanos')->where('activa', true)->whereIn('id_pizza', array_column($pedidas, 'id_pizza'))->get()->keyBy('id_pizza');
        $detalles = [];
        $subtotal = 0.0;
        foreach ($pedidas as $l) {
            $pizza = $pizzas[$l['id_pizza']] ?? throw new NegocioException('Una de las pizzas ya no está en el menú.');
            if ($pizza->agotadaHoy()) {
                throw new NegocioException("La {$pizza->nombre} está agotada por hoy.");
            }
            $precio = $pizza->precioDe($l['id_tamano']) ?? throw new NegocioException("La {$pizza->nombre} no se vende en ese tamaño.");
            $linea = round($precio * $l['cantidad'], 2);
            $detalles[] = $l + ['precio_unitario' => $precio, 'subtotal' => $linea];
            $subtotal += $linea;
        }

        return [$pedidas, $detalles, round($subtotal, 2)];
    }
}
