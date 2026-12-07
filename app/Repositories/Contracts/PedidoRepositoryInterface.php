<?php

namespace App\Repositories\Contracts;

use App\Models\Pedido;

interface PedidoRepositoryInterface
{
    /** Guarda el pedido con sus líneas de detalle y lo devuelve. */
    public function crear(array $datos, array $detalles): Pedido;

    public function actualizarEstado(Pedido $pedido, string $estado, ?string $motivo = null): void;
}
