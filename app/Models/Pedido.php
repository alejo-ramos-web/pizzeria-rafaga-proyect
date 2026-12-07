<?php

namespace App\Models;

use App\Services\ResultadoCobro;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    /** Estados y su texto en pantalla. */
    public const ESTADOS = [
        'por_confirmar' => 'Por confirmar', 'nuevo' => 'Nuevo', 'en_horno' => 'En el horno', 'listo' => 'Listo',
        'entregado' => 'Entregado', 'anulado' => 'Anulado',
    ];

    /** Motivo con que se anula un pedido web listo que nunca pasaron a recoger. */
    public const NO_RECOGIDO = 'No lo recogieron';

    /** Máquina de estados: a qué estado puede pasar cada uno. */
    public const TRANSICIONES = [
        'por_confirmar' => ['nuevo', 'anulado'],   // pedido web: el cajero lo confirma o lo rechaza
        'nuevo' => ['en_horno', 'anulado'],
        'en_horno' => ['listo'],
        'listo' => ['entregado'],
        'entregado' => [],
        'anulado' => [],
    ];

    protected $table = 'pedidos';
    protected $primaryKey = 'id_pedido';
    public $timestamps = false;
    protected $fillable = ['id_cliente', 'nombre_referencia', 'id_empleado', 'origen', 'fecha', 'descuento', 'total', 'estado', 'motivo_anulacion'];

    /** Resultado del último cobro (no se guarda en la BD; sirve para mostrar el cambio). */
    public ?ResultadoCobro $ultimoCobro = null;

    protected function casts(): array
    {
        return ['fecha' => 'datetime', 'descuento' => 'decimal:2', 'total' => 'decimal:2'];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'id_cliente');
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class, 'id_empleado');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(DetallePedido::class, 'id_pedido');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'id_pedido');
    }

    /** Cómo se llama al cliente: "Cliente mostrador · Juan" o el nombre del cliente registrado. */
    public function clienteTexto(): string
    {
        $nombre = $this->cliente->nombre ?? '—';

        return $this->nombre_referencia ? $nombre . ' · ' . $this->nombre_referencia : $nombre;
    }

    public function esWeb(): bool
    {
        return $this->origen === 'web';
    }

    public function puedePasarA(string $estado): bool
    {
        return in_array($estado, self::TRANSICIONES[$this->estado] ?? [], true);
    }

    public function estadoTexto(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function pagado(): float
    {
        return round((float) $this->pagos->sum('monto'), 2);
    }

    public function saldo(): float
    {
        if ($this->estado === 'anulado') {
            return 0.0;
        }
        return max(0, round((float) $this->total - $this->pagado(), 2));
    }

    public function subtotal(): float
    {
        return round((float) $this->total + (float) $this->descuento, 2);
    }

    /** Minutos desde que se registró (para el tablero de cocina). */
    public function minutosEspera(): int
    {
        return (int) $this->fecha->diffInMinutes(now());
    }
}
