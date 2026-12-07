<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DetallePedido extends Model
{
    protected $table = 'detalle_pedido';
    protected $primaryKey = 'id_detalle';
    public $timestamps = false;
    protected $fillable = ['id_pedido', 'id_pizza', 'id_tamano', 'cantidad', 'precio_unitario', 'subtotal'];

    protected function casts(): array
    {
        return ['precio_unitario' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'id_pedido');
    }

    public function pizza(): BelongsTo
    {
        return $this->belongsTo(Pizza::class, 'id_pizza');
    }

    public function tamano(): BelongsTo
    {
        return $this->belongsTo(Tamano::class, 'id_tamano');
    }

    /** "Hawaiana familiar" */
    public function descripcion(): string
    {
        return $this->pizza->nombre . ' ' . mb_strtolower($this->tamano->nombre);
    }
}
