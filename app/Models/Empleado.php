<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Empleado: es también el usuario que inicia sesión (rol: admin, cajero o cocina).
 */
class Empleado extends Authenticatable
{
    public const ROLES = ['admin' => 'Administrador', 'cajero' => 'Cajero', 'cocina' => 'Cocina'];

    protected $table = 'empleados';
    protected $primaryKey = 'id_empleado';
    public $timestamps = false;
    protected $rememberTokenName = '';   // no usamos "recordarme"

    protected $fillable = ['nombre', 'cargo', 'telefono', 'fecha_contratacion', 'usuario', 'password', 'rol', 'activo'];
    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'activo' => 'boolean', 'fecha_contratacion' => 'date'];
    }

    public function esAdmin(): bool
    {
        return $this->rol === 'admin';
    }

    public function tieneRol(string ...$roles): bool
    {
        return in_array($this->rol, $roles, true);
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class, 'id_empleado');
    }

    public function cajas(): HasMany
    {
        return $this->hasMany(Caja::class, 'id_empleado');
    }
}
