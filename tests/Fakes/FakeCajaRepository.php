<?php

namespace Tests\Fakes;

use App\Models\Caja;
use App\Models\Empleado;
use App\Repositories\Contracts\CajaRepositoryInterface;

class FakeCajaRepository implements CajaRepositoryInterface
{
    public ?Caja $abierta = null;

    public function abiertaDe(Empleado $empleado): ?Caja
    {
        return $this->abierta && $this->abierta->fecha_cierre === null ? $this->abierta : null;
    }

    public function hayAlgunaAbierta(): bool
    {
        return $this->abierta !== null && $this->abierta->fecha_cierre === null;
    }

    public function guardar(Caja $caja): Caja
    {
        $caja->id_caja ??= 1;
        $this->abierta = $caja;
        return $caja;
    }
}
