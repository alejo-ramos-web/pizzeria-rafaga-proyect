<?php

namespace App\Services;

use App\Exceptions\CajaCerradaException;
use App\Exceptions\NegocioException;
use App\Models\Caja;
use App\Models\Empleado;
use App\Repositories\Contracts\CajaRepositoryInterface;
use App\Repositories\Contracts\PagoRepositoryInterface;

/** Caja: apertura con un monto, cálculo de lo esperado y cierre con arqueo. */
class CajaService
{
    public function __construct(private CajaRepositoryInterface $cajas, private PagoRepositoryInterface $pagos)
    {
    }

    public function abrir(Empleado $empleado, float $montoInicial): Caja
    {
        if ($montoInicial < 0) {
            throw new NegocioException('El monto inicial no puede ser negativo.');
        }
        if ($this->cajas->abiertaDe($empleado)) {
            throw new NegocioException('Ya tienes una caja abierta.');
        }
        return $this->cajas->guardar(new Caja([
            'id_empleado' => $empleado->id_empleado,
            'fecha_apertura' => now(),
            'monto_inicial' => round($montoInicial, 2),
        ]));
    }

    /** La pizzería atiende (y acepta pedidos web) mientras haya una caja abierta. */
    public function negocioAbierto(): bool
    {
        return $this->cajas->hayAlgunaAbierta();
    }

    public function abiertaDe(Empleado $empleado): ?Caja
    {
        return $this->cajas->abiertaDe($empleado);
    }

    /** @throws CajaCerradaException */
    public function cajaAbierta(Empleado $empleado): Caja
    {
        return $this->cajas->abiertaDe($empleado) ?? throw new CajaCerradaException();
    }

    /** Efectivo que debería haber en el cajón: monto inicial + efectivo cobrado (el cambio ya está descontado). */
    public function calcularEsperado(Caja $caja): float
    {
        return round((float) $caja->monto_inicial + $this->pagos->efectivoDeCaja($caja), 2);
    }

    public function resumen(Caja $caja): array
    {
        $totales = $this->pagos->totalesPorMetodo($caja);
        return ['inicial' => (float) $caja->monto_inicial, 'totales' => $totales, 'esperado' => $this->calcularEsperado($caja)];
    }

    public function cerrar(Caja $caja, float $contado, ?string $observacion = null): Caja
    {
        if (! $caja->estaAbierta()) {
            throw new NegocioException('Esta caja ya está cerrada.');
        }
        if ($contado < 0) {
            throw new NegocioException('El monto contado no puede ser negativo.');
        }
        $esperado = $this->calcularEsperado($caja);
        if (abs($contado - $esperado) >= 0.01 && trim((string) $observacion) === '') {
            throw new NegocioException('Hay una diferencia de Bs ' . number_format($contado - $esperado, 2) . '. Escribe una observación que la explique.');
        }
        $caja->fill([
            'fecha_cierre' => now(),
            'monto_esperado' => $esperado,
            'monto_contado' => round($contado, 2),
            'observacion' => $observacion ?: null,
        ]);
        return $this->cajas->guardar($caja);
    }
}
