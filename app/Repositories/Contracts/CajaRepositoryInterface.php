<?php

namespace App\Repositories\Contracts;

use App\Models\Caja;
use App\Models\Empleado;

interface CajaRepositoryInterface
{
    public function abiertaDe(Empleado $empleado): ?Caja;

    public function guardar(Caja $caja): Caja;

    /** ¿Hay al menos una caja abierta? (la pizzería está atendiendo) */
    public function hayAlgunaAbierta(): bool;
}
