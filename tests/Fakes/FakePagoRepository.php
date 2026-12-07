<?php

namespace Tests\Fakes;

use App\Models\Caja;
use App\Models\Pago;
use App\Repositories\Contracts\PagoRepositoryInterface;

/** Repositorio en memoria: permite probar los servicios sin base de datos (gracias a la interfaz). */
class FakePagoRepository implements PagoRepositoryInterface
{
    public array $pagos = [];

    public function registrar(array $datos): Pago
    {
        $this->pagos[] = $datos;
        return new Pago($datos);
    }

    public function efectivoDeCaja(Caja $caja): float
    {
        return round(array_sum(array_map(fn ($p) => $p['metodo_pago'] === 'efectivo' && $p['id_caja'] === $caja->id_caja ? $p['monto'] : 0, $this->pagos)), 2);
    }

    public function totalesPorMetodo(Caja $caja): array
    {
        $t = ['efectivo' => 0.0, 'qr' => 0.0];
        foreach ($this->pagos as $p) {
            if ($p['id_caja'] === $caja->id_caja) {
                $t[$p['metodo_pago']] += $p['monto'];
            }
        }
        return $t;
    }
}
