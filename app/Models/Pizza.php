<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Pizza extends Model
{
    protected $table = 'pizzas';
    protected $primaryKey = 'id_pizza';
    public $timestamps = false;
    protected $fillable = ['nombre', 'id_categoria', 'imagen', 'activa', 'agotada_el'];

    protected function casts(): array
    {
        return ['activa' => 'boolean', 'agotada_el' => 'date'];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria');
    }

    /** Receta de la pizza MEDIANA: ingredientes con su cantidad (tabla pizza_ingrediente). */
    public function ingredientes(): BelongsToMany
    {
        return $this->belongsToMany(Ingrediente::class, 'pizza_ingrediente', 'id_pizza', 'id_ingrediente')
            ->withPivot('cantidad');
    }

    /** Tamaños en que se vende, con su precio (tabla pizza_tamano). */
    public function tamanos(): BelongsToMany
    {
        return $this->belongsToMany(Tamano::class, 'pizza_tamano', 'id_pizza', 'id_tamano')
            ->withPivot('precio')->orderBy('tamanos.factor');
    }

    public function precioDe(int $idTamano): ?float
    {
        $t = $this->tamanos->firstWhere('id_tamano', $idTamano);

        return $t ? (float) $t->pivot->precio : null;
    }

    /** Precio más bajo (para mostrar "desde Bs ..."). */
    public function precioDesde(): ?float
    {
        return $this->tamanos->isEmpty() ? null : (float) $this->tamanos->min('pivot.precio');
    }

    /** La marcó el cajero como agotada hoy (al día siguiente vuelve sola). */
    public function agotadaHoy(): bool
    {
        return $this->agotada_el !== null && $this->agotada_el->isToday();
    }

    public function imagenUrl(): string
    {
        return $this->imagen && is_file(public_path('img/pizzas/' . $this->imagen))
            ? asset('img/pizzas/' . $this->imagen)
            : asset('img/pizzas/sin-foto.svg');
    }
}
