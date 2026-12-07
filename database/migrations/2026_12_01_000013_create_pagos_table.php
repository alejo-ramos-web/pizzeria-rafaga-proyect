<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->id('id_pago');
            $table->foreignId('id_pedido')->constrained('pedidos', 'id_pedido');
            $table->foreignId('id_caja')->constrained('cajas', 'id_caja');
            $table->enum('metodo_pago', ['efectivo', 'qr']);
            $table->decimal('monto', 10, 2);              // lo aplicado al pedido (negativo = devolución)
            $table->decimal('monto_recibido', 10, 2)->nullable(); // solo efectivo: con cuánto pagó
            $table->dateTime('fecha_pago');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
