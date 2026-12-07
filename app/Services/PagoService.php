<?php

namespace App\Services;

use App\Exceptions\PagoInvalidoException;
use App\Models\Caja;
use App\Models\Pedido;
use App\Repositories\Contracts\PagoRepositoryInterface;

/** Cobro: pago mixto (QR + efectivo), cambio y saldo. */
class PagoService
{
    public function __construct(private PagoRepositoryInterface $pagos, private CajaService $cajas)
    {
    }

    public function calcularCambio(float $aCobrar, float $recibido): float
    {
        return max(0, round($recibido - $aCobrar, 2));
    }

    public function saldo(Pedido $pedido): float
    {
        $pedido->load('pagos');
        return $pedido->saldo();
    }

    /**
     * Aplica los pagos al saldo del pedido. Primero el QR (exacto, no da cambio)
     * y luego el efectivo, que puede dar cambio.
     *
     * @param  array{qr?: float, efectivo_recibido?: float}  $pagos
     */
    public function aplicar(Pedido $pedido, array $pagos, Caja $caja): ResultadoCobro
    {
        $qr = round((float) ($pagos['qr'] ?? 0), 2);
        $recibido = round((float) ($pagos['efectivo_recibido'] ?? 0), 2);
        if ($qr < 0 || $recibido < 0) {
            throw new PagoInvalidoException('Los montos no pueden ser negativos.');
        }

        if ($pedido->estado === 'por_confirmar') {
            throw new PagoInvalidoException('Primero confirma el pedido web.');
        }
        $saldo = $this->saldo($pedido);
        if ($saldo <= 0.001 && ($qr > 0 || $recibido > 0)) {
            throw new PagoInvalidoException('Este pedido ya está pagado: no se registró ningún cobro.');
        }
        $digital = $qr;
        if ($digital > $saldo + 0.001) {
            throw new PagoInvalidoException('El QR no puede superar el saldo (Bs ' . number_format($saldo, 2) . '): no da cambio.');
        }

        $ahora = now();
        if ($qr > 0) {
            $this->pagos->registrar(['id_pedido' => $pedido->id_pedido, 'id_caja' => $caja->id_caja,
                'metodo_pago' => 'qr', 'monto' => $qr, 'monto_recibido' => null, 'fecha_pago' => $ahora]);
        }

        $resto = round($saldo - $digital, 2);
        $efectivo = min($recibido, $resto);
        $cambio = $this->calcularCambio($resto, $recibido);
        $cambioInsuficiente = false;
        if ($efectivo > 0) {
            // ¿hay suficiente efectivo en el cajón para dar el cambio?
            // (el billete recibido no sirve para dar su propio cambio: se compara con lo que ya había)
            $cambioInsuficiente = $cambio > $this->cajas->calcularEsperado($caja) + 0.001;
            $this->pagos->registrar(['id_pedido' => $pedido->id_pedido, 'id_caja' => $caja->id_caja,
                'metodo_pago' => 'efectivo', 'monto' => $efectivo, 'monto_recibido' => $recibido, 'fecha_pago' => $ahora]);
        }

        return new ResultadoCobro(
            cambio: $cambio,
            saldo: round($resto - $efectivo, 2),
            efectivoAplicado: round($efectivo, 2),
            digitalAplicado: $digital,
            cambioInsuficiente: $cambioInsuficiente,
        );
    }

    /** Al anular un pedido: devuelve lo cobrado registrando pagos negativos en la caja. */
    public function devolver(Pedido $pedido, Caja $caja): float
    {
        $pedido->load('pagos');
        $devuelto = 0.0;
        foreach ($pedido->pagos->groupBy('metodo_pago') as $metodo => $lista) {
            $monto = round((float) $lista->sum('monto'), 2);
            if ($monto > 0) {
                $this->pagos->registrar(['id_pedido' => $pedido->id_pedido, 'id_caja' => $caja->id_caja,
                    'metodo_pago' => $metodo, 'monto' => -$monto, 'monto_recibido' => null, 'fecha_pago' => now()]);
                $devuelto += $monto;
            }
        }
        return round($devuelto, 2);
    }
}
