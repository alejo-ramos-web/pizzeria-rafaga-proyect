<?php

namespace App\Exceptions;

class StockInsuficienteException extends NegocioException
{
    public function __construct(public readonly string $ingrediente, public readonly float $falta)
    {
        parent::__construct("Stock insuficiente de {$ingrediente} (faltan " . rtrim(rtrim(number_format($falta, 3, '.', ''), '0'), '.') . ').');
    }
}
