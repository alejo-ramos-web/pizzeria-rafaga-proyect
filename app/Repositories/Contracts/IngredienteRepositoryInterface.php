<?php

namespace App\Repositories\Contracts;

use App\Models\Ingrediente;

interface IngredienteRepositoryInterface
{
    /** Busca el ingrediente bloqueando la fila mientras dura la transacción. */
    public function buscar(int $id): Ingrediente;

    /** Suma (o resta, si delta es negativo) al stock. */
    public function ajustarStock(int $id, float $delta): void;
}
