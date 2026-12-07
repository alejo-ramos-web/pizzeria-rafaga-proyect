<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Ingrediente extends Model
{
    protected $table = 'ingredientes';
    protected $primaryKey = 'id_ingrediente';
    public $timestamps = false;
    protected $fillable = ['nombre', 'unidad_medida', 'stock', 'stock_minimo', 'id_proveedor'];

    protected function casts(): array
    {
        return ['stock' => 'decimal:3', 'stock_minimo' => 'decimal:3'];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor');
    }

    public function pizzas(): BelongsToMany
    {
        return $this->belongsToMany(Pizza::class, 'pizza_ingrediente', 'id_ingrediente', 'id_pizza')
            ->withPivot('cantidad');
    }

    public function stockBajo(): bool
    {
        return (float) $this->stock <= (float) $this->stock_minimo;
    }
}
