<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    protected $table = 'categorias';
    protected $primaryKey = 'id_categoria';
    public $timestamps = false;
    protected $fillable = ['nombre_categoria', 'descripcion'];

    public function pizzas(): HasMany
    {
        return $this->hasMany(Pizza::class, 'id_categoria');
    }
}
