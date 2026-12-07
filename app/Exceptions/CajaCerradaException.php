<?php

namespace App\Exceptions;

class CajaCerradaException extends NegocioException
{
    public function __construct()
    {
        parent::__construct('No tienes una caja abierta. Abre la caja antes de vender o cobrar.');
    }
}
