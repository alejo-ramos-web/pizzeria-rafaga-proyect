<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id('id_pedido');
            $table->foreignId('id_cliente')->constrained('clientes', 'id_cliente');
            $table->string('nombre_referencia', 60)->nullable();   // "nombre para llamar" si no se registra (Cliente mostrador)
            $table->foreignId('id_empleado')->nullable()->constrained('empleados', 'id_empleado');   // vacío mientras un pedido web no se confirma
            $table->enum('origen', ['mostrador', 'web'])->default('mostrador');
            $table->dateTime('fecha');
            $table->decimal('descuento', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->enum('estado', ['por_confirmar', 'nuevo', 'en_horno', 'listo', 'entregado', 'anulado'])->default('nuevo');
            $table->string('motivo_anulacion', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
