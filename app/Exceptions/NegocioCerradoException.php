<?php

namespace App\Exceptions;

class NegocioCerradoException extends NegocioException
{
    public function __construct()
    {
        parent::__construct('En este momento estamos cerrados y no recibimos pedidos en línea. Revisa nuestro horario.');
    }
}
