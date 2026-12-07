<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una compra o reposición de un ingrediente (entrada de stock con su origen y costo). */
class Reposicion extends Model
{
    protected $table = 'reposiciones';
    protected $primaryKey = 'id_reposicion';
    public $timestamps = false;
    protected $fillable = ['id_ingrediente', 'cantidad', 'id_proveedor', 'lugar', 'costo', 'id_empleado', 'fecha'];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:3', 'costo' => 'decimal:2', 'fecha' => 'datetime'];
    }

    public function ingrediente(): BelongsTo
    {
        return $this->belongsTo(Ingrediente::class, 'id_ingrediente');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'id_proveedor');
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'id_empleado');
    }

    /** "Frutas Ichilo" o "Mercado Yapacaní" */
    public function dondeTexto(): string
    {
        return $this->proveedor?->nombre ?? ($this->lugar ?: 'Mercado u otro lugar');
    }
}
