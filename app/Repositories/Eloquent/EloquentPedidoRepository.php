<?php

namespace App\Repositories\Eloquent;

use App\Models\Pedido;
use App\Repositories\Contracts\PedidoRepositoryInterface;

class EloquentPedidoRepository implements PedidoRepositoryInterface
{
    public function crear(array $datos, array $detalles): Pedido
    {
        $pedido = Pedido::create($datos);
        $pedido->detalles()->createMany($detalles);

        return $pedido->load('detalles.pizza', 'cliente');
    }

    public function actualizarEstado(Pedido $pedido, string $estado, ?string $motivo = null): void
    {
        $pedido->estado = $estado;
        if ($motivo !== null) {
            $pedido->motivo_anulacion = $motivo;
        }
        $pedido->save();
    }
}
