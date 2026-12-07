<?php

namespace App\Services;

/** Lo que devuelve PagoService::aplicar(): cuánto cambio dar y cuánto queda por cobrar. */
final class ResultadoCobro
{
    public function __construct(
        public readonly float $cambio,
        public readonly float $saldo,
        public readonly float $efectivoAplicado,
        public readonly float $digitalAplicado,
        public readonly bool $cambioInsuficiente = false,
    ) {
    }
}
