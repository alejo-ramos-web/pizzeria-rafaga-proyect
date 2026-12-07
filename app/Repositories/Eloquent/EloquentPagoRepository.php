<?php

namespace App\Repositories\Eloquent;

use App\Models\Caja;
use App\Models\Pago;
use App\Repositories\Contracts\PagoRepositoryInterface;

class EloquentPagoRepository implements PagoRepositoryInterface
{
    public function registrar(array $datos): Pago
    {
        return Pago::create($datos);
    }

    public function efectivoDeCaja(Caja $caja): float
    {
        return round((float) Pago::where('id_caja', $caja->id_caja)->where('metodo_pago', 'efectivo')->sum('monto'), 2);
    }

    public function totalesPorMetodo(Caja $caja): array
    {
        $totales = array_fill_keys(array_keys(Pago::METODOS), 0.0);
        $filas = Pago::where('id_caja', $caja->id_caja)
            ->selectRaw('metodo_pago, SUM(monto) as total')->groupBy('metodo_pago')->get();
        foreach ($filas as $fila) {
            $totales[$fila->metodo_pago] = round((float) $fila->total, 2);
        }
        return $totales;
    }
}
