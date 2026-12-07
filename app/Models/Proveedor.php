<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proveedor extends Model
{
    protected $table = 'proveedores';
    protected $primaryKey = 'id_proveedor';
    public $timestamps = false;
    protected $fillable = ['nombre', 'telefono', 'direccion'];

    public function ingredientes(): HasMany
    {
        return $this->hasMany(Ingrediente::class, 'id_proveedor');
    }
}
