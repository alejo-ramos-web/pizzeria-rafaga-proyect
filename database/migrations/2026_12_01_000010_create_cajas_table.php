<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cajas', function (Blueprint $table) {
            $table->id('id_caja');
            $table->foreignId('id_empleado')->constrained('empleados', 'id_empleado');
            $table->dateTime('fecha_apertura');
            $table->decimal('monto_inicial', 10, 2);
            $table->dateTime('fecha_cierre')->nullable();
            $table->decimal('monto_esperado', 10, 2)->nullable();
            $table->decimal('monto_contado', 10, 2)->nullable();
            $table->string('observacion', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cajas');
    }
};
