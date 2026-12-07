<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    public const METODOS = ['efectivo' => 'Efectivo', 'qr' => 'QR'];

    protected $table = 'pagos';
    protected $primaryKey = 'id_pago';
    public $timestamps = false;
    protected $fillable = ['id_pedido', 'id_caja', 'metodo_pago', 'monto', 'monto_recibido', 'fecha_pago'];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2', 'monto_recibido' => 'decimal:2', 'fecha_pago' => 'datetime'];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'id_pedido');
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'id_caja');
    }

    /** Cambio entregado (solo efectivo). */
    public function cambio(): float
    {
        if ($this->metodo_pago !== 'efectivo' || $this->monto_recibido === null) {
            return 0.0;
        }
        return max(0, round((float) $this->monto_recibido - (float) $this->monto, 2));
    }

    public function metodoTexto(): string
    {
        return self::METODOS[$this->metodo_pago] ?? $this->metodo_pago;
    }
}
