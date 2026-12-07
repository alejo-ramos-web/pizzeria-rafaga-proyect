<?php

namespace App\Repositories\Eloquent;

use App\Models\Ingrediente;
use App\Repositories\Contracts\IngredienteRepositoryInterface;

class EloquentIngredienteRepository implements IngredienteRepositoryInterface
{
    public function buscar(int $id): Ingrediente
    {
        return Ingrediente::lockForUpdate()->findOrFail($id);
    }

    public function ajustarStock(int $id, float $delta): void
    {
        $ingrediente = Ingrediente::lockForUpdate()->findOrFail($id);
        $ingrediente->stock = round((float) $ingrediente->stock + $delta, 3);
        $ingrediente->save();
    }
}
