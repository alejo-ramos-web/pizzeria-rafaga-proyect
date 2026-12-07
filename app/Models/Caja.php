<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Caja extends Model
{
    protected $table = 'cajas';
    protected $primaryKey = 'id_caja';
    public $timestamps = false;
    protected $fillable = ['id_empleado', 'fecha_apertura', 'monto_inicial', 'fecha_cierre', 'monto_esperado', 'monto_contado', 'observacion'];

    protected function casts(): array
    {
        return [
            'fecha_apertura' => 'datetime', 'fecha_cierre' => 'datetime', 'monto_inicial' => 'decimal:2',
            'monto_esperado' => 'decimal:2', 'monto_contado' => 'decimal:2',
        ];
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'id_empleado');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'id_caja');
    }

    public function estaAbierta(): bool
    {
        return $this->fecha_cierre === null;
    }

    /** Contado − esperado (negativo = faltante). */
    public function diferencia(): ?float
    {
        return $this->monto_contado === null ? null : round((float) $this->monto_contado - (float) $this->monto_esperado, 2);
    }
}
