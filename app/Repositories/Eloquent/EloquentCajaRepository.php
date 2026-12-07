<?php

namespace App\Repositories\Eloquent;

use App\Models\Caja;
use App\Models\Empleado;
use App\Repositories\Contracts\CajaRepositoryInterface;

class EloquentCajaRepository implements CajaRepositoryInterface
{
    public function abiertaDe(Empleado $empleado): ?Caja
    {
        return Caja::where('id_empleado', $empleado->id_empleado)->whereNull('fecha_cierre')->latest('fecha_apertura')->first();
    }

    public function guardar(Caja $caja): Caja
    {
        $caja->save();
        return $caja;
    }

    public function hayAlgunaAbierta(): bool
    {
        return Caja::whereNull('fecha_cierre')->exists();
    }
}
