<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Tamaño de pizza: escala la receta con su factor y usa su propia masa preparada. */
class Tamano extends Model
{
    protected $table = 'tamanos';
    protected $primaryKey = 'id_tamano';
    public $timestamps = false;
    protected $fillable = ['nombre', 'diametro_cm', 'factor', 'id_ingrediente_masa'];

    protected function casts(): array
    {
        return ['factor' => 'decimal:2', 'diametro_cm' => 'integer'];
    }

    public function masa(): BelongsTo
    {
        return $this->belongsTo(Ingrediente::class, 'id_ingrediente_masa');
    }

    /** Precio sugerido a partir del precio de la mediana, redondeado a 0.50. */
    public function precioSugerido(float $precioMediana): float
    {
        return round($precioMediana * (float) $this->factor * 2) / 2;
    }
}
