<?php

namespace App\Repositories\Contracts;

use App\Models\Caja;
use App\Models\Pago;

interface PagoRepositoryInterface
{
    public function registrar(array $datos): Pago;

    /** Efectivo neto que entró al cajón en esa caja (lo aplicado a pedidos, menos devoluciones). */
    public function efectivoDeCaja(Caja $caja): float;

    /** Totales por método de pago: ['efectivo' => .., 'qr' => ..]. */
    public function totalesPorMetodo(Caja $caja): array;
}
