<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    /** Cliente genérico para quien no quiere registrarse: no acumula puntos. */
    public const MOSTRADOR = 'Cliente mostrador';

    protected $table = 'clientes';
    protected $primaryKey = 'id_cliente';
    public $timestamps = false;
    protected $fillable = ['nombre', 'telefono', 'direccion', 'email'];

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'id_cliente');
    }

    public function esMostrador(): bool
    {
        return $this->nombre === self::MOSTRADOR;
    }

    /**
     * Puntos de fidelidad: 1 punto por visita (cada pedido ENTREGADO), sin importar cuánto pidió.
     * Se calculan de los pedidos, no se guardan aparte. El canje queda como mejora futura.
     */
    public function puntos(): int
    {
        if ($this->esMostrador()) {
            return 0;
        }

        return (int) ($this->attributes['puntos'] ?? $this->pedidos()->where('estado', 'entregado')->count());
    }

    /** Agrega la columna calculada "puntos" a la consulta (evita una consulta por cliente). */
    public function scopeConPuntos(Builder $q): Builder
    {
        return $q->withCount(['pedidos as puntos' => fn ($p) => $p->where('estado', 'entregado')]);
    }
}
